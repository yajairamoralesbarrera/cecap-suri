<?php

namespace App\Services;

use App\Models\DiplomaTemplate;
use App\Models\Enrollment;
use App\Models\GraduationRecord;
use App\Models\InstitutionSetting;
use App\Models\SoftSkillAttendance;
use App\Models\SoftSkillRecord;
use App\Models\SoftSkillWeek;
use App\Models\Student;
use App\Models\StudentLifecycleEvent;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GraduationService
{
    public function evaluateEligibility(Enrollment $enrollment): array
    {
        $enrollment->loadMissing(['edition.course', 'officeSolvencyRecordedByUser']);
        $course = $enrollment->edition->course;
        $settings = InstitutionSetting::current();

        $finalGrade = $enrollment->calculateFinalGrade();
        $attendance = $enrollment->calculateAttendancePercent();
        $balance = $enrollment->pendingBalance();

        $financeEnabled = $settings->isModuleEnabled('finanzas');
        $officeSolvencyDelivered = (bool) $enrollment->office_solvency_delivered;
        $solvencyMode = $financeEnabled ? 'finanzas' : 'oficina';

        $gradePassed = $finalGrade >= (float) $course->min_passing_grade;
        $attendancePassed = $attendance >= (float) $course->min_attendance_percent;
        $isSolvent = $financeEnabled
            ? ($balance <= 0.00 || $officeSolvencyDelivered)
            : $officeSolvencyDelivered;
        $solvencyRequired = (bool) $settings->require_financial_solvency_for_graduation;
        $solvencyPassed = ! $solvencyRequired || $isSolvent;

        return [
            'final_grade' => $finalGrade,
            'min_grade' => (float) $course->min_passing_grade,
            'grade_passed' => $gradePassed,
            'attendance_percent' => $attendance,
            'min_attendance' => (float) $course->min_attendance_percent,
            'attendance_passed' => $attendancePassed,
            'pending_balance' => $balance,
            'finance_enabled' => $financeEnabled,
            'solvency_mode' => $solvencyMode,
            'office_solvency_delivered' => $officeSolvencyDelivered,
            'office_solvency_recorded_by_name' => $enrollment->officeSolvencyRecordedByUser?->name,
            'office_solvency_recorded_at' => $enrollment->office_solvency_recorded_at,
            'office_solvency_notes' => $enrollment->office_solvency_notes,
            'is_solvent' => $isSolvent,
            'solvency_required' => $solvencyRequired,
            'solvency_passed' => $solvencyPassed,
            'eligible' => $gradePassed && $attendancePassed && $solvencyPassed,
            'needs_office_solvency' => ! $financeEnabled && $solvencyRequired && ! $officeSolvencyDelivered,
            'needs_solvency_exception' => $gradePassed && $attendancePassed && ! $solvencyPassed,
        ];
    }

    /**
     * Registra o revierte la constancia física de solvencia entregada por la alumna en oficina de CeCap
     * (Directora, Coordinadora Académica, Coordinadora de Área, Secretaría o Asistente Administrativo).
     */
    public function recordOfficeSolvencyDelivery(
        Enrollment $enrollment,
        bool $delivered = true,
        ?string $notes = null,
        ?User $actor = null
    ): Enrollment {
        $actor ??= Auth::user();
        if (! $actor || ! $actor->hasEffectivePermission('graduacion.solvency_certificate.record')) {
            abort(403, 'Solo Dirección, Coordinación Académica, Coordinación de Área, Secretaría o Asistente Administrativo pueden registrar la entrega de solvencia en oficina.');
        }

        $old = $enrollment->only(['office_solvency_delivered', 'office_solvency_recorded_by', 'office_solvency_notes']);
        $cleanNotes = filled($notes) ? trim((string) $notes) : null;

        $enrollment->update([
            'office_solvency_delivered' => $delivered,
            'office_solvency_recorded_by' => $delivered ? $actor->id : null,
            'office_solvency_recorded_at' => $delivered ? now() : null,
            'office_solvency_notes' => $delivered ? $cleanNotes : null,
            'updated_by' => $actor->id,
        ]);

        StudentLifecycleEvent::create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'event_type' => $delivered ? 'solvencia_oficina_entregada' : 'solvencia_oficina_revertida',
            'from_status' => $enrollment->status,
            'to_status' => $enrollment->status,
            'description' => $delivered
                ? sprintf('Constancia de solvencia recibida en oficina por %s.%s', $actor->name, $cleanNotes ? ' Ref: '.$cleanNotes : '')
                : sprintf('Registro de solvencia en oficina revertido por %s.', $actor->name),
            'metadata' => ['notes' => $cleanNotes],
            'recorded_by' => $actor->id,
            'created_at' => now(),
        ]);

        AuditService::log(
            event: $delivered ? 'graduation.office_solvency_delivered' : 'graduation.office_solvency_reverted',
            module: 'graduacion',
            auditable: $enrollment,
            oldValues: $old,
            newValues: $enrollment->fresh()->only(['office_solvency_delivered', 'office_solvency_recorded_by', 'office_solvency_notes']),
            reason: $cleanNotes ?: ($delivered ? 'Constancia de solvencia entregada en oficina CeCap' : 'Reversión de constancia de solvencia en oficina')
        );

        return $enrollment->fresh(['officeSolvencyRecordedByUser']);
    }

    /**
     * Evalúa si una alumna cumple el % mínimo parametrizable de asistencia en Habilidades Blandas
     * para emitir la Carta de Habilidades Blandas con todas las sesiones/habilidades cursadas.
     */
    public function evaluateSoftSkillsLetterEligibility(Student $student): array
    {
        $minAttendance = InstitutionSetting::current()->softSkillsMinAttendancePercent();

        $attendances = SoftSkillAttendance::with('week')
            ->where('student_id', $student->id)
            ->whereHas('week', fn ($q) => $q->where('has_session', true))
            ->get()
            ->sortBy(fn (SoftSkillAttendance $a) => $a->week?->week_start_date?->toDateString() ?? '')
            ->values();

        $records = SoftSkillRecord::with(['enrollment.edition.course', 'evaluator'])
            ->where('student_id', $student->id)
            ->where('is_archived', false)
            ->orderBy('evaluated_on')
            ->orderBy('id')
            ->get();

        $totalSessions = $attendances->count();
        $attendedWorkshops = $attendances->whereIn('status', ['presente', 'justificada'])->values();
        $attendedSessions = $attendedWorkshops->count();
        $attendancePercent = $totalSessions > 0 ? round(($attendedSessions / $totalSessions) * 100, 1) : 0.0;
        $hasSystemWeeks = SoftSkillWeek::query()->where('has_session', true)->exists();

        if ($totalSessions > 0) {
            $eligible = $attendancePercent >= $minAttendance;
            $reason = $eligible
                ? null
                : sprintf(
                    'Asistencia insuficiente en Habilidades Blandas: %.1f%% (%d de %d sesiones). Se requiere un mínimo de %.0f%%.',
                    $attendancePercent,
                    $attendedSessions,
                    $totalSessions,
                    $minAttendance
                );
        } elseif (! $hasSystemWeeks && $records->isNotEmpty()) {
            $eligible = true;
            $attendancePercent = 100.0;
            $reason = null;
        } else {
            $eligible = false;
            $reason = sprintf(
                'La alumna no registra sesiones cursadas de Habilidades Blandas (mínimo requerido: %.0f%%).',
                $minAttendance
            );
        }

        return [
            'total_sessions' => $totalSessions,
            'attended_sessions' => $attendedSessions,
            'attendance_percent' => $attendancePercent,
            'min_attendance' => $minAttendance,
            'attended_workshops' => $attendedWorkshops,
            'records' => $records,
            'eligible' => $eligible,
            'reason' => $reason,
        ];
    }

    public function existingActNumberForEdition(int $courseEditionId): ?string
    {
        return GraduationRecord::query()
            ->where('status', 'emitido')
            ->whereNotNull('act_number')
            ->whereHas('enrollment', fn ($q) => $q->where('course_edition_id', $courseEditionId))
            ->orderBy('id')
            ->value('act_number');
    }

    public function recalculateAcademicExcellenceForEdition(int $courseEditionId): void
    {
        $emitted = GraduationRecord::query()
            ->where('status', 'emitido')
            ->whereHas('enrollment', fn ($q) => $q->where('course_edition_id', $courseEditionId))
            ->get(['id', 'final_grade']);

        if ($emitted->isEmpty()) {
            return;
        }

        $maxGrade = (float) $emitted->max(fn (GraduationRecord $g) => (float) $g->final_grade);
        $allIds = $emitted->pluck('id')->all();
        $topIds = $emitted
            ->filter(fn (GraduationRecord $g) => abs((float) $g->final_grade - $maxGrade) < 0.005)
            ->pluck('id')
            ->all();

        GraduationRecord::query()->whereIn('id', $allIds)->update(['is_academic_excellence' => false]);
        if (! empty($topIds)) {
            GraduationRecord::query()->whereIn('id', $topIds)->update(['is_academic_excellence' => true]);
        }
    }

    protected function validateEligibilityAndSolvency(
        Enrollment $enrollment,
        bool $solvencyException,
        ?string $solvencyExceptionReason,
        ?User $actor
    ): array {
        $eval = $this->evaluateEligibility($enrollment);

        if (! $eval['grade_passed'] || ! $eval['attendance_passed']) {
            throw ValidationException::withMessages([
                'eligibility' => sprintf(
                    'La alumna no cumple requisitos académicos (Nota %.2f/100 [mín. %.0f], Asistencia %.1f%% [mín. %.0f%%]).',
                    $eval['final_grade'],
                    $eval['min_grade'],
                    $eval['attendance_percent'],
                    $eval['min_attendance']
                ),
            ]);
        }

        if (! $eval['solvency_passed']) {
            if (! $solvencyException) {
                $message = $eval['solvency_mode'] === 'oficina'
                    ? 'La alumna aún no ha entregado la constancia de solvencia en oficina de CeCap (requerida mientras Finanzas y Caja está desactivado). Regístrela en Graduación o solicite excepción de Dirección.'
                    : sprintf(
                        'La alumna mantiene un saldo pendiente de ₡%s. Se requiere solvencia financiera o excepción exclusiva de Dirección.',
                        number_format($eval['pending_balance'], 2)
                    );

                throw ValidationException::withMessages([
                    'solvency' => $message,
                ]);
            }

            if (! $actor || ! $actor->hasAnyRole(['direccion', 'super_admin'])) {
                throw ValidationException::withMessages([
                    'solvency' => 'Solo Dirección o Super Administrador puede autorizar excepciones de solvencia para graduación.',
                ]);
            }

            if (trim((string) $solvencyExceptionReason) === '') {
                throw ValidationException::withMessages([
                    'solvency_exception_reason' => 'Debe indicar el motivo formal para la excepción de solvencia.',
                ]);
            }
        }

        return $eval;
    }

    public function approveForDraftAct(
        Enrollment $enrollment,
        bool $solvencyException = false,
        ?string $solvencyExceptionReason = null,
        ?User $actor = null
    ): GraduationRecord {
        $actor ??= Auth::user();
        $eval = $this->validateEligibilityAndSolvency($enrollment, $solvencyException, $solvencyExceptionReason, $actor);

        $existing = GraduationRecord::query()->where('enrollment_id', $enrollment->id)->first();
        if ($existing && $existing->status === 'emitido') {
            throw ValidationException::withMessages([
                'enrollment' => 'Esta matrícula ya cuenta con Acta definitiva emitida.',
            ]);
        }

        $enrollment->loadMissing('edition.course');
        $defaultTemplate = DiplomaTemplate::resolveForCourse($enrollment->edition?->course_id, 'egreso');

        $payload = [
            'student_id' => $enrollment->student_id,
            'diploma_template_id' => $defaultTemplate?->id,
            'final_grade' => $eval['final_grade'],
            'attendance_percent' => $eval['attendance_percent'],
            'is_financially_solvent' => $eval['is_solvent'],
            'solvency_exception_authorized' => $solvencyException && ! $eval['is_solvent'],
            'solvency_exception_reason' => $solvencyException && ! $eval['is_solvent'] ? trim((string) $solvencyExceptionReason) : null,
            'solvency_exception_by' => $solvencyException && ! $eval['is_solvent'] ? $actor?->id : null,
            'status' => 'borrador',
            'issued_by' => $actor?->id ?? 1,
            'approved_by' => $actor?->id,
            'approved_at' => now(),
        ];

        $record = $existing
            ? tap($existing)->update($payload)
            : GraduationRecord::create(array_merge(['enrollment_id' => $enrollment->id], $payload));

        AuditService::log(
            event: 'graduation.draft_approved',
            module: 'graduacion',
            auditable: $record,
            newValues: $record->only(['enrollment_id', 'student_id', 'final_grade', 'attendance_percent', 'solvency_exception_authorized', 'status']),
            reason: $solvencyExceptionReason
        );

        return $record;
    }

    public function withdrawFromDraftAct(GraduationRecord $draft, ?User $actor = null): void
    {
        if ($draft->status !== 'borrador') {
            throw ValidationException::withMessages([
                'draft' => 'Solo se pueden retirar alumnas que aún estén en borrador pendiente de envío definitivo.',
            ]);
        }

        $old = $draft->only(['status']);
        $draft->update([
            'status' => 'retirada_borrador',
            'approved_by' => null,
            'approved_at' => null,
        ]);

        AuditService::log(
            event: 'graduation.draft_withdrawn',
            module: 'graduacion',
            auditable: $draft,
            oldValues: $old,
            newValues: ['status' => 'retirada_borrador'],
            reason: 'Alumna retirada del borrador de Acta antes del envío definitivo'
        );
    }

    public function finalizeEditionAct(
        int $courseEditionId,
        string $tomo,
        string $folio,
        string $startingAsiento,
        string $graduationDate,
        ?int $templateId = null,
        ?string $actNumber = null,
        ?User $actor = null
    ) {
        $actor ??= Auth::user();

        $drafts = GraduationRecord::with(['student', 'enrollment.edition.course'])
            ->where('status', 'borrador')
            ->whereHas('enrollment', fn ($q) => $q->where('course_edition_id', $courseEditionId))
            ->orderBy('id')
            ->get();

        if ($drafts->isEmpty()) {
            throw ValidationException::withMessages([
                'draft' => 'No hay alumnas aprobadas en borrador para emitir el Acta definitiva de este curso.',
            ]);
        }

        $cleanTomo = trim($tomo);
        $cleanFolio = trim($folio);
        $cleanStartingAsiento = trim($startingAsiento);

        // Estrictamente 1 Acta por curso/cohorte
        $editionExistingAct = $this->existingActNumberForEdition($courseEditionId);
        $requestedAct = filled($actNumber) ? trim((string) $actNumber) : null;

        if ($editionExistingAct !== null) {
            if ($requestedAct !== null && $requestedAct !== $editionExistingAct) {
                throw ValidationException::withMessages([
                    'act_number' => sprintf(
                        'Este curso/cohorte ya tiene abierta el Acta oficial "%s". No se permite crear una segunda Acta para el mismo curso.',
                        $editionExistingAct
                    ),
                ]);
            }
            $finalActNumber = $editionExistingAct;
        } else {
            $finalActNumber = $requestedAct ?: GraduationRecord::nextActNumber();
        }

        $usedByOtherEdition = GraduationRecord::query()
            ->where('status', 'emitido')
            ->where('act_number', $finalActNumber)
            ->whereHas('enrollment', fn ($q) => $q->where('course_edition_id', '!=', $courseEditionId))
            ->exists();

        if ($usedByOtherEdition) {
            throw ValidationException::withMessages([
                'act_number' => sprintf('El N.° de Acta "%s" ya pertenece a otro curso/cohorte. Cada curso/cohorte debe tener su propia Acta.', $finalActNumber),
            ]);
        }

        $isNewActNumber = ! GraduationRecord::query()
            ->where('status', 'emitido')
            ->where('act_number', $finalActNumber)
            ->exists();

        // Calcular secuencia de asientos (conservando ceros a la izquierda, ej. 002 -> 002, 003, 004)
        $asientoPrefix = '';
        $asientoNum = 1;
        $asientoPad = 3;
        if (preg_match('/^(.*?)(\d+)$/', $cleanStartingAsiento, $m)) {
            $asientoPrefix = $m[1];
            $asientoPad = max(1, strlen($m[2]));
            $asientoNum = (int) $m[2];
        } else {
            throw ValidationException::withMessages([
                'asiento' => 'El Asiento inicial debe terminar en un número entero (ej. 001 o 145).',
            ]);
        }

        $assignedAsientos = [];
        foreach ($drafts as $idx => $draft) {
            $candidateAsiento = $asientoPrefix.str_pad((string) ($asientoNum + $idx), $asientoPad, '0', STR_PAD_LEFT);
            $duplicate = GraduationRecord::query()
                ->where('status', 'emitido')
                ->where('tomo', $cleanTomo)
                ->where('folio', $cleanFolio)
                ->where('asiento', $candidateAsiento)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'asiento' => sprintf('Ya existe un registro en Tomo %s, Folio %s, Asiento %s.', $cleanTomo, $cleanFolio, $candidateAsiento),
                ]);
            }
            $assignedAsientos[$draft->id] = $candidateAsiento;
        }

        $courseId = $drafts->first()?->enrollment?->edition?->course_id;
        $template = $templateId
            ? DiplomaTemplate::find($templateId)
            : DiplomaTemplate::resolveForCourse($courseId, 'egreso');

        return DB::transaction(function () use (
            $courseEditionId,
            $drafts,
            $assignedAsientos,
            $cleanTomo,
            $cleanFolio,
            $finalActNumber,
            $isNewActNumber,
            $graduationDate,
            $template,
            $actor
        ) {
            $lastAsiento = null;

            foreach ($drafts as $draft) {
                $asientoValue = $assignedAsientos[$draft->id];
                $lastAsiento = $asientoValue;

                $draft->update([
                    'diploma_template_id' => $template?->id ?? $draft->diploma_template_id,
                    'tomo' => $cleanTomo,
                    'folio' => $cleanFolio,
                    'asiento' => $asientoValue,
                    'act_number' => $finalActNumber,
                    'graduation_date' => $graduationDate,
                    'status' => 'emitido',
                    'issued_by' => $actor?->id ?? $draft->issued_by ?? 1,
                    'finalized_by' => $actor?->id,
                    'finalized_at' => now(),
                ]);

                $enrollment = $draft->enrollment;
                $oldStatus = $enrollment->status;
                $enrollment->update(['status' => 'graduada']);
                $draft->student->update(['status' => 'graduada']);

                StudentLifecycleEvent::create([
                    'student_id' => $draft->student_id,
                    'enrollment_id' => $draft->enrollment_id,
                    'event_type' => 'graduacion_emitida',
                    'from_status' => $oldStatus,
                    'to_status' => 'graduada',
                    'description' => sprintf('Acta definitiva %s (Tomo %s, Folio %s, Asiento %s) emitida.', $finalActNumber, $cleanTomo, $cleanFolio, $asientoValue),
                    'metadata' => ['solvency_exception' => $draft->solvency_exception_authorized],
                    'recorded_by' => $actor?->id,
                    'created_at' => now(),
                ]);

                AuditService::log(
                    event: 'graduation.issued',
                    module: 'graduacion',
                    auditable: $draft,
                    newValues: $draft->only(['act_number', 'tomo', 'folio', 'asiento', 'verification_token', 'solvency_exception_authorized']),
                    reason: $draft->solvency_exception_reason
                );
            }

            $this->recalculateAcademicExcellenceForEdition($courseEditionId);

            // Avanzar consecutivos del libro
            $setting = InstitutionSetting::query()->first();
            if ($setting) {
                $updates = [
                    'graduation_current_tomo' => $cleanTomo,
                    'graduation_current_folio' => $cleanFolio,
                ];
                if ($lastAsiento && preg_match('/(\d+)$/', $lastAsiento, $mAs)) {
                    $asInt = (int) $mAs[1];
                    if ($asInt >= (int) ($setting->graduation_next_asiento ?? 1)) {
                        $updates['graduation_next_asiento'] = $asInt + 1;
                    }
                }
                if ($isNewActNumber && preg_match('/(\d+)$/', $finalActNumber, $mAct)) {
                    $actInt = (int) $mAct[1];
                    if ($actInt >= (int) ($setting->graduation_next_act_number ?? 1)) {
                        $updates['graduation_next_act_number'] = $actInt + 1;
                    }
                }
                $setting->update($updates);
                InstitutionSetting::clearCache();
            }

            return $drafts->map(fn (GraduationRecord $g) => $g->fresh());
        });
    }

    public function issueGraduation(
        Enrollment $enrollment,
        string $tomo,
        string $folio,
        string $asiento,
        string $graduationDate,
        ?int $templateId = null,
        bool $solvencyException = false,
        ?string $solvencyExceptionReason = null,
        ?User $actor = null,
        ?string $actNumber = null
    ): GraduationRecord {
        $actor ??= Auth::user();
        $eval = $this->validateEligibilityAndSolvency($enrollment, $solvencyException, $solvencyExceptionReason, $actor);

        $cleanTomo = trim($tomo);
        $cleanFolio = trim($folio);
        $cleanAsiento = trim($asiento);

        $duplicate = GraduationRecord::query()
            ->where('status', 'emitido')
            ->where('tomo', $cleanTomo)
            ->where('folio', $cleanFolio)
            ->where('asiento', $cleanAsiento)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'asiento' => sprintf('Ya existe un registro en Tomo %s, Folio %s, Asiento %s.', $cleanTomo, $cleanFolio, $cleanAsiento),
            ]);
        }

        // Estrictamente 1 Acta por curso / cohorte
        $editionExistingAct = $this->existingActNumberForEdition((int) $enrollment->course_edition_id);
        $requestedAct = filled($actNumber) ? trim((string) $actNumber) : null;

        if ($editionExistingAct !== null) {
            if ($requestedAct !== null && $requestedAct !== $editionExistingAct) {
                throw ValidationException::withMessages([
                    'act_number' => sprintf(
                        'Este curso/cohorte ya tiene abierta el Acta oficial "%s". Todas las graduadas de esta cohorte deben incorporarse a esa misma Acta.',
                        $editionExistingAct
                    ),
                ]);
            }
            $finalActNumber = $editionExistingAct;
        } else {
            $finalActNumber = $requestedAct ?: GraduationRecord::nextActNumber();
        }

        // No permitir que un N.° de Acta de otro curso/cohorte se mezcle con este curso
        $usedByOtherEdition = GraduationRecord::query()
            ->where('status', 'emitido')
            ->where('act_number', $finalActNumber)
            ->whereHas('enrollment', fn ($q) => $q->where('course_edition_id', '!=', $enrollment->course_edition_id))
            ->exists();

        if ($usedByOtherEdition) {
            throw ValidationException::withMessages([
                'act_number' => sprintf('El N.° de Acta "%s" ya pertenece a otro curso/cohorte. Cada curso/cohorte debe tener su propia Acta.', $finalActNumber),
            ]);
        }

        $isNewActNumber = ! GraduationRecord::query()
            ->where('status', 'emitido')
            ->where('act_number', $finalActNumber)
            ->exists();

        return DB::transaction(function () use (
            $enrollment,
            $eval,
            $cleanTomo,
            $cleanFolio,
            $cleanAsiento,
            $finalActNumber,
            $isNewActNumber,
            $graduationDate,
            $templateId,
            $solvencyException,
            $solvencyExceptionReason,
            $actor
        ): GraduationRecord {
            $enrollment->loadMissing('edition.course');
            $template = $templateId
                ? DiplomaTemplate::find($templateId)
                : DiplomaTemplate::resolveForCourse($enrollment->edition?->course_id, 'egreso');

            $existing = GraduationRecord::query()->where('enrollment_id', $enrollment->id)->first();
            $payload = [
                'student_id' => $enrollment->student_id,
                'diploma_template_id' => $template?->id,
                'final_grade' => $eval['final_grade'],
                'attendance_percent' => $eval['attendance_percent'],
                'is_financially_solvent' => $eval['is_solvent'],
                'solvency_exception_authorized' => $solvencyException && ! $eval['is_solvent'],
                'solvency_exception_reason' => $solvencyException ? $solvencyExceptionReason : null,
                'solvency_exception_by' => $solvencyException ? $actor?->id : null,
                'tomo' => $cleanTomo,
                'folio' => $cleanFolio,
                'asiento' => $cleanAsiento,
                'act_number' => $finalActNumber,
                'graduation_date' => $graduationDate,
                'status' => 'emitido',
                'issued_by' => $actor?->id ?? 1,
                'approved_by' => $existing?->approved_by ?? $actor?->id,
                'approved_at' => $existing?->approved_at ?? now(),
                'finalized_by' => $actor?->id,
                'finalized_at' => now(),
            ];

            $record = $existing
                ? tap($existing)->update($payload)
                : GraduationRecord::create(array_merge(['enrollment_id' => $enrollment->id], $payload));

            $oldStatus = $enrollment->status;
            $enrollment->update(['status' => 'graduada']);
            $enrollment->student->update(['status' => 'graduada']);

            $this->recalculateAcademicExcellenceForEdition((int) $enrollment->course_edition_id);

            // Avanzar automáticamente el Asiento y (solo si se abrió una Acta nueva) el consecutivo de Acta
            $setting = InstitutionSetting::query()->first();
            if ($setting) {
                $updates = [
                    'graduation_current_tomo' => $cleanTomo,
                    'graduation_current_folio' => $cleanFolio,
                ];
                if (preg_match('/(\d+)$/', $cleanAsiento, $mAs)) {
                    $asInt = (int) $mAs[1];
                    if ($asInt >= (int) ($setting->graduation_next_asiento ?? 1)) {
                        $updates['graduation_next_asiento'] = $asInt + 1;
                    }
                }
                if ($isNewActNumber && preg_match('/(\d+)$/', $finalActNumber, $mAct)) {
                    $actInt = (int) $mAct[1];
                    if ($actInt >= (int) ($setting->graduation_next_act_number ?? 1)) {
                        $updates['graduation_next_act_number'] = $actInt + 1;
                    }
                }
                $setting->update($updates);
                InstitutionSetting::clearCache();
            }

            StudentLifecycleEvent::create([
                'student_id' => $enrollment->student_id,
                'enrollment_id' => $enrollment->id,
                'event_type' => 'graduacion_emitida',
                'from_status' => $oldStatus,
                'to_status' => 'graduada',
                'description' => sprintf('Acta %s (Tomo %s, Folio %s, Asiento %s) emitida.', $record->act_number, $record->tomo, $record->folio, $record->asiento),
                'metadata' => ['solvency_exception' => $record->solvency_exception_authorized],
                'recorded_by' => $actor?->id,
                'created_at' => now(),
            ]);

            AuditService::log(
                event: 'graduation.issued',
                module: 'graduacion',
                auditable: $record,
                newValues: $record->only(['act_number', 'tomo', 'folio', 'asiento', 'verification_token', 'solvency_exception_authorized']),
                reason: $solvencyExceptionReason
            );

            return $record->fresh();
        });
    }

    public function generateVerificationQrSvg(string $url, int $size = 140): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd
        );

        return (new Writer($renderer))->writeString($url);
    }
}
