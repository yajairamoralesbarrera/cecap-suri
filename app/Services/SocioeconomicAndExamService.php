<?php

namespace App\Services;

use App\Models\InstitutionSetting;
use App\Models\ProficiencyExamSession;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SocioeconomicAndExamService
{
    /**
     * Evalúa de forma inmediata el estudio socioeconómico usando la tabla parametrizable de InstitutionSetting.
     * Calcula Ingreso Neto Disponible = max(0, ingresos - gastos) y determina el % de beca sugerido.
     *
     * @return array{
     *   monthly_income: float,
     *   monthly_expenses: float,
     *   net_income: float,
     *   household_size: ?int,
     *   per_capita_net: ?float,
     *   suggested_percent: float,
     *   bracket_label: string
     * }
     */
    public function evaluateScholarship(
        float $monthlyIncome,
        float $monthlyExpenses,
        ?int $householdSize = null,
        ?InstitutionSetting $settings = null
    ): array {
        $income = round(max(0.0, $monthlyIncome), 2);
        $expenses = round(max(0.0, $monthlyExpenses), 2);
        $net = round(max(0.0, $income - $expenses), 2);
        $size = ($householdSize !== null && $householdSize > 0) ? $householdSize : null;
        $perCapita = $size ? round($net / $size, 2) : null;

        $settings = $settings ?? InstitutionSetting::current();
        $brackets = $settings->socioeconomicScholarshipBrackets();

        $suggested = 0.0;
        $label = 'Sin Beca Socioeconómica';

        foreach ($brackets as $row) {
            $min = isset($row['min_net_income']) && $row['min_net_income'] !== '' && $row['min_net_income'] !== null
                ? (float) $row['min_net_income']
                : 0.0;
            $max = isset($row['max_net_income']) && $row['max_net_income'] !== '' && $row['max_net_income'] !== null
                ? (float) $row['max_net_income']
                : null;

            if ($net >= $min && ($max === null || $net <= $max)) {
                $suggested = round(max(0.0, min(100.0, (float) ($row['scholarship_percent'] ?? 0))), 2);
                $label = trim((string) ($row['label'] ?? 'Tramo Socioeconómico')) ?: 'Tramo Socioeconómico';
                break;
            }
        }

        return [
            'monthly_income' => $income,
            'monthly_expenses' => $expenses,
            'net_income' => $net,
            'household_size' => $size,
            'per_capita_net' => $perCapita,
            'suggested_percent' => $suggested,
            'bracket_label' => $label,
        ];
    }

    /**
     * Crea o actualiza una fecha parametrizada de Examen de Suficiencia (Inglés o Computación).
     * Regla institucional estricta: Inglés y Computación NO pueden coincidir en el mismo día ni horario.
     */
    public function saveExamSession(
        string $subjectType,
        string $examDate,
        string $startTime,
        string $endTime,
        ?int $teacherId = null,
        ?string $teacherName = null,
        ?string $location = null,
        ?float $feeAmount = null,
        int $maxCapacity = 30,
        ?string $notes = null,
        ?int $editingSessionId = null
    ): ProficiencyExamSession {
        if (! in_array($subjectType, [ProficiencyExamSession::TYPE_ENGLISH, ProficiencyExamSession::TYPE_COMPUTING], true)) {
            throw ValidationException::withMessages([
                'exam_subject_type' => 'El tipo de examen de suficiencia debe ser Inglés o Computación.',
            ]);
        }

        if ($endTime <= $startTime) {
            throw ValidationException::withMessages([
                'exam_end_time' => 'La hora de fin del examen debe ser posterior a la hora de inicio.',
            ]);
        }

        $otherType = $subjectType === ProficiencyExamSession::TYPE_ENGLISH
            ? ProficiencyExamSession::TYPE_COMPUTING
            : ProficiencyExamSession::TYPE_ENGLISH;
        $otherLabel = $otherType === ProficiencyExamSession::TYPE_COMPUTING ? 'Computación' : 'Inglés';

        // Regla estricta: ambos exámenes (Inglés y Computación) NO pueden coincidir en día ni horario
        $otherTypeSameDay = ProficiencyExamSession::query()
            ->where('is_active', true)
            ->where('subject_type', $otherType)
            ->whereDate('exam_date', $examDate)
            ->when($editingSessionId, fn ($q) => $q->where('id', '!=', $editingSessionId))
            ->first();

        if ($otherTypeSameDay) {
            throw ValidationException::withMessages([
                'exam_date' => sprintf(
                    'Choque de calendario: ya existe un examen de suficiencia de %s el %s (%s–%s). Los exámenes de Inglés y Computación no pueden coincidir en el mismo día ni horario.',
                    $otherLabel,
                    $otherTypeSameDay->exam_date?->format('d/m/Y') ?? $examDate,
                    $otherTypeSameDay->start_time,
                    $otherTypeSameDay->end_time
                ),
            ]);
        }

        // Evitar superposición de horario para la misma profesora o misma materia en la misma fecha
        $sameDayOverlap = ProficiencyExamSession::query()
            ->where('is_active', true)
            ->whereDate('exam_date', $examDate)
            ->when($editingSessionId, fn ($q) => $q->where('id', '!=', $editingSessionId))
            ->where(function ($q) use ($subjectType, $teacherId): void {
                $q->where('subject_type', $subjectType);
                if ($teacherId) {
                    $q->orWhere('teacher_id', $teacherId);
                }
            })
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->first();

        if ($sameDayOverlap) {
            throw ValidationException::withMessages([
                'exam_start_time' => sprintf(
                    'Choque de horario: ya existe una sesión activa de %s el %s de %s a %s.',
                    $sameDayOverlap->subjectLabel(),
                    $sameDayOverlap->exam_date?->format('d/m/Y') ?? $examDate,
                    $sameDayOverlap->start_time,
                    $sameDayOverlap->end_time
                ),
            ]);
        }

        $resolvedTeacherName = trim((string) $teacherName);
        if ($teacherId && $resolvedTeacherName === '') {
            $resolvedTeacherName = (string) (User::where('id', $teacherId)->value('name') ?? '');
        }

        $payload = [
            'subject_type' => $subjectType,
            'exam_date' => $examDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'teacher_id' => $teacherId ?: null,
            'teacher_name' => $resolvedTeacherName !== '' ? $resolvedTeacherName : null,
            'location' => trim((string) $location) !== '' ? trim((string) $location) : null,
            'fee_amount' => $feeAmount !== null && $feeAmount >= 0 ? round($feeAmount, 2) : null,
            'max_capacity' => max(1, $maxCapacity),
            'notes' => trim((string) $notes) !== '' ? trim((string) $notes) : null,
            'is_active' => true,
        ];

        if ($editingSessionId) {
            $session = ProficiencyExamSession::findOrFail($editingSessionId);
            $old = $session->only(['subject_type', 'exam_date', 'start_time', 'end_time', 'teacher_id', 'fee_amount']);
            $session->update($payload);
            AuditService::log('direction.proficiency_exam_session_updated', 'direccion', $session, $old, $session->fresh()->only(array_keys($old)));

            return $session->fresh();
        }

        $payload['created_by'] = Auth::id();
        $session = ProficiencyExamSession::create($payload);
        AuditService::log('direction.proficiency_exam_session_created', 'direccion', $session, null, $session->only(['subject_type', 'exam_date', 'start_time', 'end_time', 'teacher_id', 'fee_amount']));

        return $session;
    }
}
