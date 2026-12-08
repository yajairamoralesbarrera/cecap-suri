<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Picklist;
use App\Models\StudentLifecycleEvent;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DropoutReportService
{
    public function recordDropout(
        Enrollment $enrollment,
        string $reasonCode,
        ?string $notes = null,
        ?string $dropoutDate = null
    ): Enrollment {
        if ($enrollment->status === 'graduada') {
            throw ValidationException::withMessages([
                'dropout' => 'No se puede registrar deserción en una matrícula ya graduada.',
            ]);
        }

        if ($enrollment->status === 'desertora') {
            throw ValidationException::withMessages([
                'dropout' => 'Esta matrícula ya se encuentra registrada en estado de deserción.',
            ]);
        }

        if (! in_array($enrollment->status, ['confirmada', 'en_curso'], true)) {
            throw ValidationException::withMessages([
                'dropout' => 'Solo se puede registrar deserción en matrículas confirmadas o en curso.',
            ]);
        }

        $reason = Picklist::query()
            ->where('group_key', 'dropout_reason')
            ->where('code', $reasonCode)
            ->where('is_active', true)
            ->first();

        if (! $reason) {
            throw ValidationException::withMessages([
                'dropout_reason_code' => 'Seleccione un motivo de deserción válido del catálogo (picklist).',
            ]);
        }

        $effectiveAt = $dropoutDate
            ? Carbon::parse($dropoutDate)->setTimeFrom(now())
            : now();

        $oldStatus = $enrollment->status;
        $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        DB::transaction(function () use ($enrollment, $reason, $cleanNotes, $effectiveAt, $oldStatus): void {
            $enrollment->update([
                'status' => 'desertora',
                'dropout_reason_code' => $reason->code,
                'dropout_notes' => $cleanNotes,
                'dropped_out_at' => $effectiveAt,
                'dropped_out_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            StudentLifecycleEvent::create([
                'student_id' => $enrollment->student_id,
                'enrollment_id' => $enrollment->id,
                'event_type' => 'desercion',
                'title' => sprintf('Deserción registrada — %s', $reason->label),
                'description' => $cleanNotes ?: 'Deserción de alumna registrada en el curso.',
                'event_date' => $effectiveAt,
                'metadata' => [
                    'previous_status' => $oldStatus,
                    'dropout_reason_code' => $reason->code,
                    'dropout_reason_label' => $reason->label,
                ],
                'created_by' => Auth::id(),
            ]);

            AuditService::log(
                event: 'enrollment.dropout_recorded',
                module: 'seguimiento',
                auditable: $enrollment,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => 'desertora',
                    'dropout_reason_code' => $reason->code,
                    'dropout_reason_label' => $reason->label,
                    'dropped_out_at' => $effectiveAt->toDateTimeString(),
                ],
                reason: $cleanNotes ?: $reason->label
            );
        });

        return $enrollment->fresh(['student', 'edition.course', 'droppedOutByUser']);
    }

    public function reinstateDropout(Enrollment $enrollment, string $reason): Enrollment
    {
        if ($enrollment->status !== 'desertora') {
            throw ValidationException::withMessages([
                'dropout' => 'Solo se pueden reintegrar matrículas en estado de deserción.',
            ]);
        }

        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 4) {
            throw ValidationException::withMessages([
                'dropout' => 'Indique el motivo del reintegro para la bitácora de auditoría.',
            ]);
        }

        $old = $enrollment->only(['status', 'dropout_reason_code', 'dropout_notes', 'dropped_out_at']);

        DB::transaction(function () use ($enrollment, $cleanReason, $old): void {
            $enrollment->update([
                'status' => 'confirmada',
                'dropout_reason_code' => null,
                'dropout_notes' => null,
                'dropped_out_at' => null,
                'dropped_out_by' => null,
                'updated_by' => Auth::id(),
            ]);

            StudentLifecycleEvent::create([
                'student_id' => $enrollment->student_id,
                'enrollment_id' => $enrollment->id,
                'event_type' => 'reintegro_desercion',
                'title' => 'Alumna reintegrada tras deserción',
                'description' => $cleanReason,
                'event_date' => now(),
                'metadata' => ['previous_dropout_reason' => $old['dropout_reason_code']],
                'created_by' => Auth::id(),
            ]);

            AuditService::log(
                event: 'enrollment.dropout_reinstated',
                module: 'seguimiento',
                auditable: $enrollment,
                oldValues: $old,
                newValues: ['status' => 'confirmada'],
                reason: $cleanReason
            );
        });

        return $enrollment->fresh();
    }

    /**
     * Construye el reporte consolidado de deserción por cursos y por motivos.
     *
     * @param  list<int>|null  $scopedCategoryIds
     * @return array{
     *     summary: array<string, mixed>,
     *     by_course: Collection<int, array<string, mixed>>,
     *     by_reason: Collection<int, array<string, mixed>>,
     *     records: Collection<int, Enrollment>
     * }
     */
    public function buildReport(
        ?int $courseId = null,
        ?int $editionId = null,
        ?string $reasonCode = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?array $scopedCategoryIds = null
    ): array {
        $reasonLabels = Picklist::query()
            ->where('group_key', 'dropout_reason')
            ->pluck('label', 'code')
            ->all();

        // Universo base de matrículas efectivas (para calcular tasa real de deserción por curso)
        $baseQuery = Enrollment::query()
            ->whereIn('status', ['confirmada', 'en_curso', 'finalizada', 'graduada', 'reprobada', 'no_aprobada', 'desertora'])
            ->with(['student', 'edition.course.category', 'droppedOutByUser']);

        if ($scopedCategoryIds !== null) {
            $baseQuery->whereHas('edition.course', fn ($q) => $q->whereIn('academic_category_id', $scopedCategoryIds));
        }
        if ($courseId) {
            $baseQuery->whereHas('edition', fn ($q) => $q->where('course_id', $courseId));
        }
        if ($editionId) {
            $baseQuery->where('course_edition_id', $editionId);
        }

        $allEnrollments = $baseQuery->get();

        // Deserciones filtradas por motivo y rango de fecha de deserción
        $dropouts = $allEnrollments
            ->where('status', 'desertora')
            ->filter(function (Enrollment $enr) use ($reasonCode, $dateFrom, $dateTo): bool {
                if ($reasonCode && $enr->dropout_reason_code !== $reasonCode) {
                    return false;
                }
                if ($dateFrom && $enr->dropped_out_at && $enr->dropped_out_at->toDateString() < $dateFrom) {
                    return false;
                }
                if ($dateTo && $enr->dropped_out_at && $enr->dropped_out_at->toDateString() > $dateTo) {
                    return false;
                }

                return true;
            })
            ->sortByDesc(fn (Enrollment $e) => $e->dropped_out_at?->timestamp ?? $e->updated_at?->timestamp ?? 0)
            ->values();

        // Resumen por curso
        $byCourse = $allEnrollments
            ->groupBy(fn (Enrollment $e) => (int) ($e->edition?->course_id ?? 0))
            ->map(function (Collection $group, int $cId) use ($dropouts, $reasonLabels): array {
                /** @var Enrollment $first */
                $first = $group->first();
                $course = $first->edition?->course;
                $courseDropouts = $dropouts->filter(fn (Enrollment $d) => (int) ($d->edition?->course_id ?? 0) === $cId);
                $totalEnrolled = $group->count();
                $dropCount = $courseDropouts->count();
                $rate = $totalEnrolled > 0 ? round(($dropCount / $totalEnrolled) * 100, 1) : 0.0;

                $topReasonCode = $courseDropouts
                    ->groupBy('dropout_reason_code')
                    ->map->count()
                    ->sortDesc()
                    ->keys()
                    ->first();

                return [
                    'course_id' => $cId,
                    'course_code' => $course?->code ?? '—',
                    'course_name' => $course?->name ?? 'Sin curso',
                    'category_name' => $course?->category?->name ?? '—',
                    'total_enrolled' => $totalEnrolled,
                    'active_or_completed' => max(0, $totalEnrolled - $dropCount),
                    'dropouts_count' => $dropCount,
                    'dropout_rate' => $rate,
                    'top_reason' => $topReasonCode ? ($reasonLabels[$topReasonCode] ?? $topReasonCode) : '—',
                ];
            })
            ->sortByDesc('dropouts_count')
            ->values();

        // Resumen por motivo
        $totalDropouts = $dropouts->count();
        $byReason = $dropouts
            ->groupBy(fn (Enrollment $d) => $d->dropout_reason_code ?: 'sin_motivo')
            ->map(function (Collection $group, string $code) use ($reasonLabels, $totalDropouts): array {
                $cnt = $group->count();

                return [
                    'code' => $code,
                    'label' => $reasonLabels[$code] ?? ($code === 'sin_motivo' ? 'Sin motivo especificado' : $code),
                    'count' => $cnt,
                    'share_percent' => $totalDropouts > 0 ? round(($cnt / $totalDropouts) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('count')
            ->values();

        $totalEnrolled = $allEnrollments->count();
        $globalRate = $totalEnrolled > 0 ? round(($totalDropouts / $totalEnrolled) * 100, 1) : 0.0;

        return [
            'summary' => [
                'total_enrolled' => $totalEnrolled,
                'total_dropouts' => $totalDropouts,
                'dropout_rate_percent' => $globalRate,
                'top_reason_label' => $byReason->first()['label'] ?? 'Sin deserciones',
                'courses_affected' => $byCourse->where('dropouts_count', '>', 0)->count(),
            ],
            'by_course' => $byCourse,
            'by_reason' => $byReason,
            'records' => $dropouts,
        ];
    }
}
