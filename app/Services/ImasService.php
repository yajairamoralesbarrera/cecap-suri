<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\ImasDisbursement;
use App\Models\ImasMonthlyLetter;
use App\Models\Payer;
use App\Models\SoftSkillAttendance;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImasService
{
    /** @var array<int, string> */
    public const MONTHS = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    public static function monthName(int $month): string
    {
        return self::MONTHS[$month] ?? sprintf('Mes %02d', $month);
    }

    public static function periodLabel(int $year, int $month): string
    {
        return sprintf('%s de %04d', self::monthName($month), $year);
    }

    public function findOrCreateImasPayer(): Payer
    {
        $payer = Payer::query()
            ->where(function ($q): void {
                $q->whereRaw('LOWER(full_name) LIKE ?', ['%imas%'])
                    ->orWhere('payer_type', 'institucion_publica');
            })
            ->orderBy('id')
            ->first();

        if ($payer) {
            return $payer;
        }

        return Payer::create([
            'payer_type' => 'institucion_publica',
            'full_name' => 'IMAS — Instituto Mixto de Ayuda Social',
            'identification_number' => '4-000-042139',
            'is_active' => true,
        ]);
    }

    public function markStudentAsImasSponsored(User $actor, Student $student): Student
    {
        $imasPayer = $this->findOrCreateImasPayer();

        if ((int) $student->sponsor_payer_id !== (int) $imasPayer->id) {
            $old = ['sponsor_payer_id' => $student->sponsor_payer_id];
            $student->update([
                'sponsor_payer_id' => $imasPayer->id,
                'updated_by' => $actor->id,
            ]);

            AuditService::log(
                event: 'imas.student_sponsored',
                module: 'imas',
                auditable: $student,
                oldValues: $old,
                newValues: ['sponsor_payer_id' => $imasPayer->id]
            );
        }

        return $student->fresh(['sponsorPayer', 'enrollments.edition.course']);
    }

    /**
     * Devuelve todas las alumnas patrocinadas por IMAS (por patrocinador, beca, recibo o abono IMAS).
     */
    public function sponsoredStudents(?string $search = null, ?int $courseId = null): Collection
    {
        $students = Student::query()
            ->with([
                'sponsorPayer',
                'enrollments.edition.course',
                'enrollments.edition.shift',
                'enrollments.edition.modality',
            ])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get()
            ->filter(fn (Student $s) => $s->hasImasSponsor())
            ->values();

        if ($courseId) {
            $students = $students->filter(function (Student $s) use ($courseId): bool {
                return $s->enrollments->contains(fn (Enrollment $e) => (int) ($e->edition?->course_id ?? 0) === $courseId);
            })->values();
        }

        $term = mb_strtolower(trim((string) $search));
        if ($term !== '') {
            $students = $students->filter(function (Student $s) use ($term): bool {
                return str_contains(mb_strtolower($s->full_name), $term)
                    || str_contains(mb_strtolower((string) $s->identification_number), $term)
                    || str_contains(mb_strtolower((string) $s->student_code), $term);
            })->values();
        }

        return $students;
    }

    public function primaryEnrollmentFor(Student $student, ?int $enrollmentId = null): ?Enrollment
    {
        $enrollments = $student->relationLoaded('enrollments')
            ? $student->enrollments
            : $student->enrollments()->with(['edition.course', 'edition.shift', 'edition.modality'])->get();

        if ($enrollmentId) {
            $match = $enrollments->firstWhere('id', $enrollmentId);
            if ($match) {
                return $match;
            }
        }

        $priority = ['en_curso', 'confirmada', 'egresada', 'graduada', 'lista_espera', 'preinscrita'];
        foreach ($priority as $st) {
            $found = $enrollments->firstWhere('status', $st);
            if ($found) {
                return $found;
            }
        }

        return $enrollments->first();
    }

    /**
     * Calcula el nivel de asistencia mensual real de una alumna para un mes/año específico.
     *
     * @return array{
     *   year: int,
     *   month: int,
     *   period_label: string,
     *   start_date: string,
     *   end_date: string,
     *   total_sessions: int,
     *   present: int,
     *   late: int,
     *   excused: int,
     *   absent: int,
     *   effective_attended: int,
     *   attendance_percent: float,
     *   level_label: string,
     *   level_badge: string,
     *   soft_skills_total: int,
     *   soft_skills_attended: int,
     *   soft_skills_absent: int,
     *   soft_skills_percent: float,
     *   by_subject: Collection,
     *   records: Collection,
     *   soft_skills_records: Collection
     * }
     */
    public function calculateMonthlyAttendance(
        Student $student,
        int $year,
        int $month,
        ?int $enrollmentId = null
    ): array {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();

        $attQuery = AttendanceRecord::query()
            ->with(['edition.course', 'subject', 'recorder'])
            ->where('student_id', $student->id)
            ->where('is_current', true)
            ->whereDate('session_date', '>=', $start->toDateString())
            ->whereDate('session_date', '<=', $end->toDateString())
            ->orderBy('session_date')
            ->orderBy('id');

        if ($enrollmentId) {
            $attQuery->where('enrollment_id', $enrollmentId);
        }

        $records = $attQuery->get();

        $total = $records->count();
        $present = $records->where('status', 'presente')->count();
        $late = $records->where('status', 'tardia')->count();
        $excused = $records->where('status', 'justificada')->count();
        $absent = $records->where('status', 'ausente')->count();
        $effective = $present + $late + $excused;
        $percent = $total > 0 ? round(($effective / $total) * 100, 1) : 0.0;

        [$levelLabel, $levelBadge] = match (true) {
            $total === 0 => ['Sin sesiones registradas en el mes', 'slate'],
            $percent >= 95.0 => ['Excelente', 'emerald'],
            $percent >= 80.0 => ['Satisfactorio', 'green'],
            $percent >= 60.0 => ['En observación', 'amber'],
            default => ['Crítico (bajo mínimo)', 'rose'],
        };

        $bySubject = $records
            ->groupBy(fn (AttendanceRecord $r) => ($r->course_edition_id ?? 0).'-'.($r->course_subject_id ?? 0))
            ->map(function (Collection $group): array {
                /** @var AttendanceRecord $first */
                $first = $group->first();
                $t = $group->count();
                $p = $group->where('status', 'presente')->count();
                $l = $group->where('status', 'tardia')->count();
                $e = $group->where('status', 'justificada')->count();
                $a = $group->where('status', 'ausente')->count();
                $pct = $t > 0 ? round((($p + $l + $e) / $t) * 100, 1) : 0.0;

                return [
                    'course_name' => $first->edition?->course?->name ?? 'Curso',
                    'edition_name' => $first->edition?->name ?? '—',
                    'subject_label' => $first->subject
                        ? ($first->subject->code.' — '.$first->subject->name)
                        : 'Asistencia general del curso',
                    'total' => $t,
                    'present' => $p,
                    'late' => $l,
                    'excused' => $e,
                    'absent' => $a,
                    'percent' => $pct,
                ];
            })
            ->values();

        // Habilidades Blandas registradas en ese mes (si las hay)
        $softRecords = SoftSkillAttendance::query()
            ->with('week')
            ->where('student_id', $student->id)
            ->where(function ($q) use ($start, $end): void {
                $q->whereBetween('attended_date', [$start->toDateString(), $end->toDateString()])
                    ->orWhereHas('week', function ($wq) use ($start, $end): void {
                        $wq->where('has_session', true)
                            ->whereBetween('week_start_date', [$start->toDateString(), $end->toDateString()]);
                    });
            })
            ->get()
            ->filter(fn (SoftSkillAttendance $r) => $r->week === null || $r->week->has_session)
            ->values();

        $softTotal = $softRecords->count();
        $softAttended = $softRecords->whereIn('status', ['presente', 'justificada'])->count();
        $softAbsent = $softRecords->where('status', 'ausente')->count();
        $softPct = $softTotal > 0 ? round(($softAttended / $softTotal) * 100, 1) : 0.0;

        return [
            'year' => $year,
            'month' => $month,
            'period_label' => self::periodLabel($year, $month),
            'start_date' => $start->format('d/m/Y'),
            'end_date' => $end->format('d/m/Y'),
            'total_sessions' => $total,
            'present' => $present,
            'late' => $late,
            'excused' => $excused,
            'absent' => $absent,
            'effective_attended' => $effective,
            'attendance_percent' => $percent,
            'level_label' => $levelLabel,
            'level_badge' => $levelBadge,
            'soft_skills_total' => $softTotal,
            'soft_skills_attended' => $softAttended,
            'soft_skills_absent' => $softAbsent,
            'soft_skills_percent' => $softPct,
            'by_subject' => $bySubject,
            'records' => $records,
            'soft_skills_records' => $softRecords,
        ];
    }

    /**
     * Construye la matriz mensual completa por alumna IMAS y por los 9 rubros presupuestarios.
     *
     * @return array{
     *   rows: Collection,
     *   categoryTotals: array<string, float>,
     *   kpis: array<string, int|float>,
     *   disbursements: Collection
     * }
     */
    public function monthlyMatrix(int $year, int $month, ?int $courseId = null, ?string $search = null, ?int $studentId = null): array
    {
        $students = $this->sponsoredStudents($search, $courseId);
        if ($studentId) {
            $students = $students->where('id', $studentId)->values();
        }
        $studentIds = $students->pluck('id')->all();

        $disbursements = ImasDisbursement::query()
            ->with(['student', 'enrollment.edition.course', 'linkedReceipt', 'recorder', 'voider'])
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->when(! empty($studentIds), fn ($q) => $q->whereIn('student_id', $studentIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderByDesc('deposit_date')
            ->orderByDesc('id')
            ->get();

        $activeDisbursements = $disbursements->where('status', '!=', 'anulado');

        $lettersByStudent = ImasMonthlyLetter::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->when(! empty($studentIds), fn ($q) => $q->whereIn('student_id', $studentIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->get()
            ->keyBy('student_id');

        $categoryKeys = array_keys(ImasDisbursement::CATEGORIES);
        $categoryTotals = array_fill_keys($categoryKeys, 0.0);
        $grandApproved = 0.0;
        $grandDeposited = 0.0;
        $grandPending = 0.0;
        $lettersIssued = 0;
        $lettersDelivered = 0;

        $rows = $students->map(function (Student $student) use (
            $activeDisbursements,
            $lettersByStudent,
            $categoryKeys,
            &$categoryTotals,
            &$grandApproved,
            &$grandDeposited,
            &$grandPending,
            &$lettersIssued,
            &$lettersDelivered,
            $year,
            $month
        ): array {
            $studentDisb = $activeDisbursements->where('student_id', $student->id);
            $byCategory = [];
            foreach ($categoryKeys as $cat) {
                $catSum = round((float) $studentDisb->where('category', $cat)->sum('deposited_amount'), 2);
                $byCategory[$cat] = $catSum;
                $categoryTotals[$cat] = round($categoryTotals[$cat] + $catSum, 2);
            }

            $approvedTotal = round((float) $studentDisb->sum('approved_amount'), 2);
            $depositedTotal = round((float) $studentDisb->sum('deposited_amount'), 2);
            $pendingTotal = round(max(0.0, $approvedTotal - $depositedTotal), 2);

            $grandApproved = round($grandApproved + $approvedTotal, 2);
            $grandDeposited = round($grandDeposited + $depositedTotal, 2);
            $grandPending = round($grandPending + $pendingTotal, 2);

            $enrollment = $this->primaryEnrollmentFor($student);
            $attendance = $this->calculateMonthlyAttendance($student, $year, $month);
            /** @var ImasMonthlyLetter|null $letter */
            $letter = $lettersByStudent->get($student->id);
            if ($letter) {
                $lettersIssued++;
                if ($letter->delivered_at !== null) {
                    $lettersDelivered++;
                }
            }

            $otherDescriptions = $studentDisb
                ->where('category', 'otros')
                ->pluck('concept')
                ->filter()
                ->unique()
                ->implode('; ');

            return [
                'student' => $student,
                'enrollment' => $enrollment,
                'course_name' => $enrollment?->edition?->course?->name ?? 'Sin curso activo',
                'edition_name' => $enrollment?->edition?->name ?? '—',
                'by_category' => $byCategory,
                'other_descriptions' => $otherDescriptions,
                'approved_total' => $approvedTotal,
                'deposited_total' => $depositedTotal,
                'pending_total' => $pendingTotal,
                'movements_count' => $studentDisb->count(),
                'attendance' => $attendance,
                'letter' => $letter,
            ];
        });

        return [
            'rows' => $rows,
            'categoryTotals' => $categoryTotals,
            'kpis' => [
                'students_count' => $students->count(),
                'approved_total' => $grandApproved,
                'deposited_total' => $grandDeposited,
                'pending_total' => $grandPending,
                'movements_count' => $activeDisbursements->count(),
                'letters_issued' => $lettersIssued,
                'letters_delivered' => $lettersDelivered,
            ],
            'disbursements' => $disbursements,
        ];
    }

    /**
     * Registra uno o varios rubros IMAS para una alumna en un mes determinado.
     * Si apply_to_finance = true, aplica el monto de Matrícula/Mensualidades a los cargos pendientes en Finanzas y Caja.
     *
     * @param  array{
     *   student_id: int,
     *   enrollment_id?: int|null,
     *   period_year: int,
     *   period_month: int,
     *   deposit_date?: string|null,
     *   bank_reference?: string|null,
     *   imas_file_number?: string|null,
     *   status?: string,
     *   notes?: string|null,
     *   other_concept?: string|null,
     *   apply_to_finance?: bool,
     *   items: array<string, array{approved?: float|int|string|null, deposited?: float|int|string|null, concept?: string|null}>
     * }  $payload
     * @return array{disbursements: list<ImasDisbursement>, linked_receipt: \App\Models\PaymentReceipt|null}
     */
    public function recordMultiRubroDisbursement(User $actor, array $payload): array
    {
        $student = Student::with('sponsorPayer')->findOrFail((int) $payload['student_id']);
        $year = (int) $payload['period_year'];
        $month = (int) $payload['period_month'];
        $status = (string) ($payload['status'] ?? 'abonado');
        $depositDate = filled($payload['deposit_date'] ?? null) ? (string) $payload['deposit_date'] : now()->toDateString();
        $bankRef = trim((string) ($payload['bank_reference'] ?? '')) ?: null;
        $fileNumber = trim((string) ($payload['imas_file_number'] ?? '')) ?: null;
        $notes = trim((string) ($payload['notes'] ?? '')) ?: null;
        $otherConcept = trim((string) ($payload['other_concept'] ?? ''));
        $enrollmentId = ! empty($payload['enrollment_id'])
            ? (int) $payload['enrollment_id']
            : $this->primaryEnrollmentFor($student)?->id;
        $applyToFinance = (bool) ($payload['apply_to_finance'] ?? false);

        if (! in_array($status, ['abonado', 'pendiente', 'parcial'], true)) {
            throw ValidationException::withMessages(['status' => 'Estado de abono IMAS inválido.']);
        }

        if ($month < 1 || $month > 12 || $year < 2020 || $year > 2100) {
            throw ValidationException::withMessages(['period_month' => 'Seleccione un mes y año válidos.']);
        }

        $items = $payload['items'] ?? [];
        $validRows = [];

        foreach (ImasDisbursement::CATEGORIES as $catKey => $catLabel) {
            $raw = $items[$catKey] ?? null;
            if (! is_array($raw)) {
                continue;
            }
            $deposited = round(max(0.0, (float) ($raw['deposited'] ?? 0)), 2);
            $approved = round(max(0.0, (float) ($raw['approved'] ?? 0)), 2);

            if ($status === 'pendiente' && $approved <= 0 && $deposited > 0) {
                $approved = $deposited;
                $deposited = 0.0;
            } elseif ($approved <= 0 && $deposited > 0) {
                $approved = $deposited;
            }

            if ($deposited <= 0 && $approved <= 0) {
                continue;
            }

            $concept = trim((string) ($raw['concept'] ?? ''));
            if ($catKey === 'otros') {
                $concept = $concept !== '' ? $concept : $otherConcept;
                if ($concept === '') {
                    throw ValidationException::withMessages([
                        'other_concept' => 'Cuando registra monto en el rubro "Otros", debe indicar el detalle o concepto.',
                    ]);
                }
            } elseif ($concept === '') {
                $concept = sprintf('%s IMAS — %s', $catLabel, self::periodLabel($year, $month));
            }

            $validRows[] = [
                'category' => $catKey,
                'concept' => $concept,
                'approved_amount' => $approved,
                'deposited_amount' => $deposited,
            ];
        }

        if (empty($validRows)) {
            throw ValidationException::withMessages([
                'items' => 'Ingrese al menos un monto mayor a ₡0 en alguno de los rubros del IMAS.',
            ]);
        }

        $imasPayer = $this->findOrCreateImasPayer();

        return DB::transaction(function () use (
            $actor,
            $student,
            $imasPayer,
            $enrollmentId,
            $year,
            $month,
            $depositDate,
            $bankRef,
            $fileNumber,
            $status,
            $notes,
            $applyToFinance,
            $validRows
        ): array {
            // Asegurar que la alumna quede vinculada al patrocinador IMAS si no tenía patrocinador
            if (! $student->sponsor_payer_id) {
                $student->update([
                    'sponsor_payer_id' => $imasPayer->id,
                    'updated_by' => $actor->id,
                ]);
            }

            $linkedReceipt = null;
            $financeApplicableTotal = 0.0;

            if ($applyToFinance && $status !== 'pendiente') {
                foreach ($validRows as $row) {
                    if (in_array($row['category'], ['matricula', 'mensualidad'], true) && $row['deposited_amount'] > 0) {
                        $financeApplicableTotal = round($financeApplicableTotal + $row['deposited_amount'], 2);
                    }
                }

                if ($financeApplicableTotal > 0) {
                    $financeService = app(FinanceService::class);
                    $allocations = $financeService->distributeAmountByPriority($student, $financeApplicableTotal);
                    if (! empty($allocations)) {
                        $linkedReceipt = $financeService->recordPayment(
                            student: $student,
                            allocationsByChargeId: $allocations,
                            paymentMethod: 'imas',
                            payerId: $imasPayer->id,
                            enrollmentId: $enrollmentId,
                            referenceNumber: $bankRef ?: sprintf('IMAS-%04d%02d', $year, $month),
                            notes: trim(sprintf(
                                'Abono IMAS (%s) aplicado desde módulo Control IMAS.%s',
                                self::periodLabel($year, $month),
                                $notes ? ' '.$notes : ''
                            )),
                            paidAt: $depositDate
                        );
                    }
                }
            }

            $created = [];
            foreach ($validRows as $row) {
                $rowStatus = $status;
                if ($rowStatus !== 'pendiente' && $row['deposited_amount'] <= 0 && $row['approved_amount'] > 0) {
                    $rowStatus = 'pendiente';
                } elseif ($rowStatus === 'abonado' && $row['deposited_amount'] < $row['approved_amount']) {
                    $rowStatus = 'parcial';
                }

                $disb = ImasDisbursement::create([
                    'student_id' => $student->id,
                    'enrollment_id' => $enrollmentId,
                    'payer_id' => $imasPayer->id,
                    'period_year' => $year,
                    'period_month' => $month,
                    'category' => $row['category'],
                    'concept' => $row['concept'],
                    'approved_amount' => $row['approved_amount'],
                    'deposited_amount' => $row['deposited_amount'],
                    'deposit_date' => $rowStatus === 'pendiente' ? null : $depositDate,
                    'bank_reference' => $bankRef,
                    'imas_file_number' => $fileNumber,
                    'status' => $rowStatus,
                    'linked_receipt_id' => in_array($row['category'], ['matricula', 'mensualidad'], true) ? $linkedReceipt?->id : null,
                    'notes' => $notes,
                    'recorded_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $created[] = $disb;
            }

            AuditService::log(
                event: 'imas.disbursements_recorded',
                module: 'imas',
                auditable: $student,
                newValues: [
                    'period' => sprintf('%04d-%02d', $year, $month),
                    'items_count' => count($created),
                    'total_deposited' => round(collect($created)->sum('deposited_amount'), 2),
                    'total_approved' => round(collect($created)->sum('approved_amount'), 2),
                    'bank_reference' => $bankRef,
                    'linked_receipt_id' => $linkedReceipt?->id,
                ]
            );

            return [
                'disbursements' => $created,
                'linked_receipt' => $linkedReceipt,
            ];
        });
    }

    public function voidDisbursement(User $actor, ImasDisbursement $disbursement, string $reason): ImasDisbursement
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            throw ValidationException::withMessages([
                'void_reason' => 'Debe indicar un motivo detallado (mínimo 5 caracteres) para anular el abono IMAS.',
            ]);
        }

        if ($disbursement->status === 'anulado') {
            throw ValidationException::withMessages([
                'void_reason' => 'Este movimiento IMAS ya se encuentra anulado.',
            ]);
        }

        $old = ['status' => $disbursement->status, 'deposited_amount' => $disbursement->deposited_amount];

        $disbursement->update([
            'status' => 'anulado',
            'void_reason' => $cleanReason,
            'voided_at' => now(),
            'voided_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        AuditService::log(
            event: 'imas.disbursement_voided',
            module: 'imas',
            auditable: $disbursement,
            oldValues: $old,
            newValues: ['status' => 'anulado', 'void_reason' => $cleanReason]
        );

        return $disbursement->fresh();
    }

    /**
     * Genera o actualiza el registro oficial de la Carta Mensual de Asistencia IMAS para una alumna.
     */
    public function generateOrRefreshMonthlyLetter(
        User $actor,
        Student $student,
        int $year,
        int $month,
        ?int $enrollmentId = null,
        ?string $observations = null,
        bool $markDelivered = false,
        ?string $signerRole = null
    ): ImasMonthlyLetter {
        $enrollment = $this->primaryEnrollmentFor($student, $enrollmentId);
        $attendance = $this->calculateMonthlyAttendance($student, $year, $month, $enrollmentId);

        $existing = ImasMonthlyLetter::query()
            ->where('student_id', $student->id)
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->first();

        $effectiveSignerRole = $signerRole
            ?? $existing?->signer_role
            ?? 'directora';
        $signatory = \App\Models\InstitutionSetting::current()->resolveImasLetterSignatory($effectiveSignerRole);

        $payload = [
            'enrollment_id' => $enrollment?->id,
            'total_sessions' => $attendance['total_sessions'],
            'present_count' => $attendance['present'],
            'late_count' => $attendance['late'],
            'excused_count' => $attendance['excused'],
            'absent_count' => $attendance['absent'],
            'attendance_percent' => $attendance['attendance_percent'],
            'soft_skills_attended' => $attendance['soft_skills_attended'],
            'soft_skills_total' => $attendance['soft_skills_total'],
            'signer_role' => $signatory['role'],
            'signer_name' => $signatory['name'],
            'signer_title' => $signatory['title'],
            'issued_by' => $actor->id,
        ];

        if ($observations !== null) {
            $payload['observations'] = trim($observations) !== '' ? trim($observations) : null;
        }

        if ($markDelivered) {
            $payload['delivered_at'] = now();
        }

        if ($existing) {
            $existing->update($payload);
            $letter = $existing->fresh();
        } else {
            $letter = ImasMonthlyLetter::create(array_merge($payload, [
                'letter_number' => ImasMonthlyLetter::nextLetterNumber($year, $month),
                'student_id' => $student->id,
                'period_year' => $year,
                'period_month' => $month,
            ]));
        }

        AuditService::log(
            event: 'imas.monthly_letter_generated',
            module: 'imas',
            auditable: $letter,
            newValues: [
                'letter_number' => $letter->letter_number,
                'period' => sprintf('%04d-%02d', $year, $month),
                'attendance_percent' => $letter->attendance_percent,
                'signer_role' => $letter->signer_role,
                'signer_name' => $letter->signer_name,
                'delivered_at' => $letter->delivered_at?->toDateTimeString(),
            ]
        );

        return $letter;
    }

    public function markLetterDelivered(User $actor, ImasMonthlyLetter $letter): ImasMonthlyLetter
    {
        if (! $letter->delivered_at) {
            $letter->update(['delivered_at' => now()]);
            AuditService::log(
                event: 'imas.monthly_letter_delivered',
                module: 'imas',
                auditable: $letter,
                newValues: ['delivered_at' => $letter->delivered_at?->toDateTimeString()]
            );
        }

        return $letter->fresh();
    }
}
