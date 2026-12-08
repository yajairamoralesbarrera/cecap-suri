<?php

namespace App\Services;

use App\Models\StaffAttendance;
use App\Models\StaffContract;
use App\Models\StaffMember;
use App\Models\StaffPayment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffPayrollService
{
    public function __construct(protected AttachmentService $attachmentService) {}

    public function calculatePaymentBreakdown(StaffContract $contract, float $grossAmount): array
    {
        $gross = round($grossAmount, 2);

        if ($contract->hiring_regime === 'planilla_laboral') {
            $ccss = round($gross * ((float) $contract->ccss_employee_rate / 100), 2);
            $bp = round($gross * ((float) $contract->banco_popular_rate / 100), 2);
            $renta = round($gross * ((float) $contract->income_tax_rate / 100), 2);
            $aguinaldo = $contract->accrues_aguinaldo ? round($gross / 12, 2) : 0.0;
            $vacaciones = $contract->accrues_vacations ? round($gross * 0.041667, 2) : 0.0;
            $net = round(max(0.0, $gross - $ccss - $bp - $renta), 2);

            return [
                'hiring_regime' => 'planilla_laboral',
                'gross_amount' => $gross,
                'ccss_deduction' => $ccss,
                'banco_popular_deduction' => $bp,
                'income_tax_deduction' => $renta,
                'aguinaldo_provision' => $aguinaldo,
                'vacation_provision' => $vacaciones,
                'iva_amount' => 0.0,
                'net_amount' => $net,
            ];
        }

        // Servicios Profesionales Costa Rica: Factura Electrónica Hacienda + IVA (NO CCSS/BP/Aguinaldo/Vacaciones)
        $iva = round($gross * ((float) $contract->iva_rate / 100), 2);
        $net = round($gross + $iva, 2);

        return [
            'hiring_regime' => 'servicios_profesionales',
            'gross_amount' => $gross,
            'ccss_deduction' => 0.0,
            'banco_popular_deduction' => 0.0,
            'income_tax_deduction' => 0.0,
            'aguinaldo_provision' => 0.0,
            'vacation_provision' => 0.0,
            'iva_amount' => $iva,
            'net_amount' => $net,
        ];
    }

    /**
     * Calcula el subtotal bruto para profesoras por Servicios Profesionales combinando
     * horas de Clase Técnica (tarifa por hora) + sesiones de Habilidades Blandas (tarifa única).
     *
     * @return array{technical_hours: float, technical_hourly_rate: float, technical_subtotal: float, soft_skills_sessions: int, soft_skills_flat_rate: float, soft_skills_subtotal: float, gross_amount: float}
     */
    public function calculateProfessionalServicesFromClasses(
        StaffContract $contract,
        float $technicalHours = 0.0,
        int $softSkillsSessions = 0,
        ?float $technicalHourlyRate = null,
        ?float $softSkillsFlatRate = null
    ): array {
        $hours = round(max(0.0, $technicalHours), 2);
        $sessions = max(0, $softSkillsSessions);
        $techRate = $technicalHourlyRate !== null && $technicalHourlyRate > 0
            ? round($technicalHourlyRate, 2)
            : $contract->effectiveTechnicalHourlyRate();
        $hbRate = $softSkillsFlatRate !== null && $softSkillsFlatRate > 0
            ? round($softSkillsFlatRate, 2)
            : $contract->effectiveSoftSkillsFlatRate();

        $techSubtotal = round($hours * $techRate, 2);
        $hbSubtotal = round($sessions * $hbRate, 2);

        return [
            'technical_hours' => $hours,
            'technical_hourly_rate' => $techRate,
            'technical_subtotal' => $techSubtotal,
            'soft_skills_sessions' => $sessions,
            'soft_skills_flat_rate' => $hbRate,
            'soft_skills_subtotal' => $hbSubtotal,
            'gross_amount' => round($techSubtotal + $hbSubtotal, 2),
        ];
    }

    /**
     * Resume las asistencias docentes VALIDADAS y pendientes de pago de una colaboradora en un rango de fechas.
     *
     * @return array{technical_hours: float, soft_skills_sessions: int, attendance_ids: list<int>, count: int}
     */
    public function summarizeValidatedUnpaidAttendance(
        int $staffMemberId,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        $query = StaffAttendance::query()
            ->where('staff_member_id', $staffMemberId)
            ->where('validation_status', 'validada')
            ->whereNull('staff_payment_id');

        if ($dateFrom) {
            $query->whereDate('attendance_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('attendance_date', '<=', $dateTo);
        }

        $items = $query->orderBy('attendance_date')->get();

        $techHours = 0.0;
        $hbSessions = 0;
        foreach ($items as $att) {
            if ($att->class_type === StaffAttendance::TYPE_SOFT_SKILLS) {
                $hbSessions++;
            } else {
                $techHours += (float) $att->hours_worked;
            }
        }

        return [
            'technical_hours' => round($techHours, 2),
            'soft_skills_sessions' => $hbSessions,
            'attendance_ids' => $items->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'count' => $items->count(),
        ];
    }

    /**
     * Proyecta un período completo de Servicios Profesionales (ej. del 16 al 15 cuando la factura
     * debe entregarse a más tardar el día 11):
     * - Suma asistencias REALES VALIDADAS sin pagar dentro del rango [periodStart, periodEnd].
     * - Suma las horas PROGRAMADAS según horarios vigentes (regulares + reposiciones autorizadas)
     *   para las fechas pendientes hasta periodEnd (sin duplicar fechas ya registradas).
     *
     * @return array{
     *   period_start: string,
     *   period_end: string,
     *   as_of_date: string,
     *   validated_technical_hours: float,
     *   validated_soft_skills_sessions: int,
     *   validated_attendance_ids: list<int>,
     *   validated_count: int,
     *   projected_technical_hours: float,
     *   projected_items: list<array{date: string, day: string, course: string, edition: string, slot: string, hours: float, is_makeup: bool}>,
     *   total_technical_hours: float,
     *   total_soft_skills_sessions: int,
     *   gross_amount: float,
     *   iva_amount: float,
     *   net_amount: float
     * }
     */
    public function projectProfessionalPeriod(
        StaffContract $contract,
        string $periodStart,
        string $periodEnd,
        ?string $asOfDate = null
    ): array {
        if ($periodEnd < $periodStart) {
            throw ValidationException::withMessages([
                'pay_period_end' => 'La fecha de corte del período debe ser posterior o igual a la fecha de inicio.',
            ]);
        }

        $member = $contract->staffMember()->firstOrFail();
        $validated = $this->summarizeValidatedUnpaidAttendance($member->id, $periodStart, $periodEnd);

        // Fechas+cohorte que ya tienen alguna asistencia registrada (pendiente o validada) para no contar doble
        $existingKeys = StaffAttendance::query()
            ->where('staff_member_id', $member->id)
            ->where('class_type', StaffAttendance::TYPE_TECHNICAL)
            ->whereIn('validation_status', ['pendiente', 'validada'])
            ->whereDate('attendance_date', '>=', $periodStart)
            ->whereDate('attendance_date', '<=', $periodEnd)
            ->get()
            ->map(fn (StaffAttendance $a) => $a->attendance_date?->toDateString().'|'.(int) ($a->course_edition_id ?? 0))
            ->flip()
            ->all();

        $asOf = $asOfDate ?: now()->toDateString();
        $futureStart = $asOf > $periodStart ? $asOf : $periodStart;

        $projectedItems = [];
        $projectedHours = 0.0;

        if ($member->user_id && $futureStart <= $periodEnd) {
            $schedules = \App\Models\EditionSchedule::query()
                ->with(['edition.course'])
                ->where('is_active', true)
                ->where(function ($q) use ($member): void {
                    $q->where('teacher_id', $member->user_id)
                        ->orWhere(function ($q2) use ($member): void {
                            $q2->whereNull('teacher_id')
                                ->whereHas('edition', fn ($e) => $e->where('teacher_id', $member->user_id));
                        });
                })
                ->whereHas('edition', fn ($e) => $e->whereNotIn('status', ['cancelada']))
                ->whereDate('start_date', '<=', $periodEnd)
                ->whereDate('end_date', '>=', $futureStart)
                ->get();

            $cursor = \Carbon\Carbon::parse($futureStart);
            $endCarbon = \Carbon\Carbon::parse($periodEnd);
            $daysMap = config('cecap.days_of_week', []);

            while ($cursor->lte($endCarbon)) {
                $dateStr = $cursor->toDateString();
                $dow = (int) $cursor->dayOfWeekIso;

                foreach ($schedules as $sch) {
                    if ((int) $sch->day_of_week !== $dow) {
                        continue;
                    }
                    if ($sch->start_date && $dateStr < $sch->start_date->toDateString()) {
                        continue;
                    }
                    if ($sch->end_date && $dateStr > $sch->end_date->toDateString()) {
                        continue;
                    }

                    $dedupeKey = $dateStr.'|'.(int) $sch->course_edition_id;
                    if (isset($existingKeys[$dedupeKey])) {
                        continue;
                    }

                    $hrs = $sch->duration_hours;
                    if ($hrs <= 0) {
                        continue;
                    }

                    $projectedHours += $hrs;
                    $projectedItems[] = [
                        'date' => $cursor->format('d/m/Y'),
                        'day' => $daysMap[$dow] ?? 'Día '.$dow,
                        'course' => $sch->edition?->course?->name ?? 'Curso',
                        'edition' => $sch->edition?->name ?? 'Cohorte',
                        'slot' => sprintf(
                            '%s - %s',
                            \App\Models\EditionSchedule::minutesToTime((int) $sch->start_minute),
                            \App\Models\EditionSchedule::minutesToTime((int) $sch->end_minute)
                        ),
                        'hours' => $hrs,
                        'is_makeup' => (bool) $sch->is_makeup,
                    ];
                }

                $cursor->addDay();
            }
        }

        $projectedHours = round($projectedHours, 2);
        $totalTechHours = round($validated['technical_hours'] + $projectedHours, 2);
        $totalHbSessions = $validated['soft_skills_sessions'];

        $classCalc = $this->calculateProfessionalServicesFromClasses(
            contract: $contract,
            technicalHours: $totalTechHours,
            softSkillsSessions: $totalHbSessions
        );
        $fullCalc = $this->calculatePaymentBreakdown($contract, $classCalc['gross_amount']);

        return [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'as_of_date' => $asOf,
            'validated_technical_hours' => $validated['technical_hours'],
            'validated_soft_skills_sessions' => $validated['soft_skills_sessions'],
            'validated_attendance_ids' => $validated['attendance_ids'],
            'validated_count' => $validated['count'],
            'projected_technical_hours' => $projectedHours,
            'projected_items' => $projectedItems,
            'total_technical_hours' => $totalTechHours,
            'total_soft_skills_sessions' => $totalHbSessions,
            'gross_amount' => $fullCalc['gross_amount'],
            'iva_amount' => $fullCalc['iva_amount'],
            'net_amount' => $fullCalc['net_amount'],
        ];
    }

    /**
     * Concilia automáticamente una asistencia recién validada contra un pago de Servicios Profesionales
     * ya facturado con horas proyectadas cuyo rango [period_start_date, period_end_date] cubra esa fecha.
     * Evita doble pago en el mes siguiente.
     */
    public function reconcileAttendanceToProjectedPayment(StaffAttendance $attendance): ?StaffPayment
    {
        if (
            $attendance->staff_payment_id !== null
            || $attendance->validation_status !== 'validada'
            || $attendance->class_type !== StaffAttendance::TYPE_TECHNICAL
            || ! $attendance->attendance_date
        ) {
            return null;
        }

        $dateStr = $attendance->attendance_date->toDateString();

        $candidates = StaffPayment::query()
            ->with('attendances')
            ->where('staff_member_id', $attendance->staff_member_id)
            ->where('hiring_regime', 'servicios_profesionales')
            ->where('projected_technical_hours', '>', 0)
            ->whereNotNull('period_start_date')
            ->whereNotNull('period_end_date')
            ->whereDate('period_start_date', '<=', $dateStr)
            ->whereDate('period_end_date', '>=', $dateStr)
            ->orderBy('period_end_date')
            ->get();

        foreach ($candidates as $payment) {
            $rec = $payment->reconciliationStatus();
            if ($rec['missing_hours'] >= ((float) $attendance->hours_worked - 0.01)) {
                $noteSuffix = sprintf('Conciliada automáticamente con factura proyectada %s.', $payment->voucher_number);
                $existingNotes = trim((string) $attendance->validation_notes);
                $attendance->update([
                    'staff_payment_id' => $payment->id,
                    'validation_notes' => $existingNotes !== '' ? $existingNotes.' · '.$noteSuffix : $noteSuffix,
                ]);

                AuditService::log(
                    event: 'staff.attendance_reconciled_to_projected_payment',
                    module: 'personal',
                    auditable: $attendance,
                    newValues: [
                        'staff_payment_id' => $payment->id,
                        'voucher_number' => $payment->voucher_number,
                        'hours_worked' => $attendance->hours_worked,
                    ],
                    reason: $noteSuffix
                );

                return $payment;
            }
        }

        return null;
    }

    /**
     * Concilia en lote asistencias validadas pendientes dentro del rango de un pago proyectado.
     */
    public function reconcilePaymentAttendances(StaffPayment $payment): int
    {
        if (! $payment->period_start_date || ! $payment->period_end_date || (float) $payment->projected_technical_hours <= 0) {
            return 0;
        }

        $unlinked = StaffAttendance::query()
            ->where('staff_member_id', $payment->staff_member_id)
            ->where('class_type', StaffAttendance::TYPE_TECHNICAL)
            ->where('validation_status', 'validada')
            ->whereNull('staff_payment_id')
            ->whereDate('attendance_date', '>=', $payment->period_start_date->toDateString())
            ->whereDate('attendance_date', '<=', $payment->period_end_date->toDateString())
            ->orderBy('attendance_date')
            ->get();

        $count = 0;
        foreach ($unlinked as $att) {
            if ($this->reconcileAttendanceToProjectedPayment($att)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Registra asistencia de una profesora (clase técnica con horas o sesión de Habilidades Blandas).
     * Queda en estado 'pendiente' hasta validación de Dirección / Coordinación / Secretaría / Asistente Adm.
     */
    public function recordStaffAttendance(
        StaffMember $member,
        string $classType,
        string $attendanceDate,
        float $hoursWorked = 1.0,
        ?int $courseEditionId = null,
        ?string $startTime = null,
        ?string $endTime = null,
        ?string $topic = null,
        ?string $notes = null,
        ?int $recordedBy = null
    ): StaffAttendance {
        if (! in_array($classType, [StaffAttendance::TYPE_TECHNICAL, StaffAttendance::TYPE_SOFT_SKILLS], true)) {
            throw ValidationException::withMessages([
                'att_class_type' => 'El tipo de clase debe ser Clase Técnica (por hora) o Habilidades Blandas (tarifa única).',
            ]);
        }

        $cleanHours = $classType === StaffAttendance::TYPE_SOFT_SKILLS
            ? 1.00
            : round(max(0.25, $hoursWorked), 2);

        $attendance = StaffAttendance::create([
            'staff_member_id' => $member->id,
            'course_edition_id' => $classType === StaffAttendance::TYPE_TECHNICAL ? $courseEditionId : null,
            'class_type' => $classType,
            'attendance_date' => $attendanceDate,
            'start_time' => $startTime ?: null,
            'end_time' => $endTime ?: null,
            'hours_worked' => $cleanHours,
            'topic' => $topic ? trim($topic) : null,
            'notes' => $notes ? trim($notes) : null,
            'recorded_by' => $recordedBy ?? Auth::id() ?? 1,
            'validation_status' => 'pendiente',
        ]);

        AuditService::log(
            event: 'staff.attendance_recorded',
            module: 'personal',
            auditable: $attendance,
            newValues: $attendance->only(['staff_member_id', 'class_type', 'attendance_date', 'hours_worked', 'validation_status'])
        );

        return $attendance;
    }

    /**
     * Valida o rechaza una asistencia de profesora (autorizado a Dirección, Coordinación, Secretaría o Asistente Adm.).
     */
    public function reviewStaffAttendance(
        StaffAttendance $attendance,
        string $decision,
        ?string $validationNotes = null,
        ?int $validatorId = null
    ): StaffAttendance {
        if (! in_array($decision, ['validada', 'rechazada'], true)) {
            throw ValidationException::withMessages([
                'validation_status' => 'La decisión debe ser validada o rechazada.',
            ]);
        }

        if ($attendance->staff_payment_id !== null) {
            throw ValidationException::withMessages([
                'validation_status' => 'Esta asistencia ya fue liquidada en un pago y no puede modificarse.',
            ]);
        }

        if ($decision === 'rechazada' && trim((string) $validationNotes) === '') {
            throw ValidationException::withMessages([
                'validation_notes' => 'Debe indicar el motivo del rechazo de la asistencia docente.',
            ]);
        }

        $old = $attendance->only(['validation_status', 'validated_by', 'validation_notes']);

        $attendance->update([
            'validation_status' => $decision,
            'validated_by' => $validatorId ?? Auth::id() ?? 1,
            'validated_at' => now(),
            'validation_notes' => $validationNotes ? trim($validationNotes) : null,
        ]);

        AuditService::log(
            event: $decision === 'validada' ? 'staff.attendance_validated' : 'staff.attendance_rejected',
            module: 'personal',
            auditable: $attendance,
            oldValues: $old,
            newValues: $attendance->fresh()->only(['validation_status', 'validated_by', 'validation_notes']),
            reason: $validationNotes ?: ('Asistencia docente '.$decision)
        );

        $fresh = $attendance->fresh();
        if ($decision === 'validada') {
            $this->reconcileAttendanceToProjectedPayment($fresh);
        }

        return $fresh->fresh();
    }

    /**
     * Valida una Factura Electrónica de Costa Rica (clave Hacienda 50 dígitos, estructura XML si se aporta,
     * coincidencia de montos y protección anti-duplicados por clave, consecutivo y hash SHA-256).
     *
     * @return array{
     *   hacienda_key: string,
     *   invoice_number: ?string,
     *   issuer_id: ?string,
     *   xml_total: ?float,
     *   sha256: ?string,
     *   summary: string
     * }
     */
    public function validateElectronicInvoice(
        StaffContract $contract,
        float $expectedNetAmount,
        ?string $haciendaInvoiceKey = null,
        ?string $invoiceNumber = null,
        ?UploadedFile $invoiceFile = null,
        ?UploadedFile $invoiceXmlFile = null,
        bool $requireInvoiceFile = false
    ): array {
        $cleanKey = $haciendaInvoiceKey !== null ? (string) preg_replace('/\D+/', '', $haciendaInvoiceKey) : '';
        $cleanConsecutivo = $invoiceNumber !== null ? trim($invoiceNumber) : '';
        $issuerId = null;
        $xmlTotal = null;
        $sha256 = null;
        $summaryParts = [];

        if ($requireInvoiceFile && ! $invoiceFile && ! $invoiceXmlFile) {
            throw ValidationException::withMessages([
                'pay_invoice_file' => 'Para Servicios Profesionales debe adjuntar la Factura Electrónica emitida por la profesora (PDF y/o XML de Hacienda CR).',
            ]);
        }

        // Inspeccionar archivo XML de Factura Electrónica Hacienda CR si se adjuntó
        $xmlUpload = null;
        if ($invoiceXmlFile) {
            $xmlUpload = $invoiceXmlFile;
        } elseif ($invoiceFile && strtolower($invoiceFile->getClientOriginalExtension()) === 'xml') {
            $xmlUpload = $invoiceFile;
        }

        if ($xmlUpload) {
            $xmlContent = (string) @file_get_contents($xmlUpload->getRealPath());
            $xmlData = $this->parseAndValidateHaciendaXml($xmlContent);

            if ($cleanKey !== '' && $xmlData['clave'] !== $cleanKey) {
                throw ValidationException::withMessages([
                    'pay_hacienda_key' => 'La clave numérica digitada no coincide con la etiqueta <Clave> del archivo XML de Hacienda CR.',
                ]);
            }

            $cleanKey = $xmlData['clave'];
            if ($xmlData['consecutivo'] !== '') {
                $cleanConsecutivo = $xmlData['consecutivo'];
            }
            $issuerId = $xmlData['issuer_id'] ?: null;
            $xmlTotal = $xmlData['total'];

            if ($xmlTotal !== null && abs($xmlTotal - $expectedNetAmount) > 1.00) {
                throw ValidationException::withMessages([
                    'pay_invoice_file' => sprintf(
                        'El TotalComprobante del XML Hacienda (₡%s) no coincide con el total del pago con IVA (₡%s).',
                        number_format($xmlTotal, 2),
                        number_format($expectedNetAmount, 2)
                    ),
                ]);
            }

            $summaryParts[] = sprintf('XML Hacienda CR (%s) verificado', $xmlData['root_name']);
        }

        // Validar clave numérica de 50 dígitos de Hacienda CR
        if (strlen($cleanKey) !== 50) {
            throw ValidationException::withMessages([
                'hacienda_electronic_invoice_key' => 'Para Servicios Profesionales en Costa Rica es obligatoria la clave numérica de Factura Electrónica de Hacienda de exactamente 50 dígitos.',
            ]);
        }

        // Validar estructura Costa Rica (prefijo país 506 y fecha DDMMAA) cuando inicia en 506 o exige formato CR
        if (! str_starts_with($cleanKey, '506')) {
            throw ValidationException::withMessages([
                'hacienda_electronic_invoice_key' => 'La clave de Factura Electrónica de Costa Rica debe iniciar con el código de país 506 seguido de la estructura oficial de 50 dígitos de Hacienda.',
            ]);
        }

        $day = (int) substr($cleanKey, 3, 2);
        $month = (int) substr($cleanKey, 5, 2);
        if ($day < 1 || $day > 31 || $month < 1 || $month > 12) {
            throw ValidationException::withMessages([
                'hacienda_electronic_invoice_key' => 'La clave numérica de Hacienda CR contiene una fecha inválida en los dígitos 4 al 7 (DDMM).',
            ]);
        }

        // Extraer consecutivo oficial (posiciones 22 a 41, 20 dígitos) si no se indicó explícitamente
        if ($cleanConsecutivo === '') {
            $cleanConsecutivo = substr($cleanKey, 21, 20);
        }

        // Validar integridad básica del PDF si se adjuntó PDF
        $primaryFile = $invoiceFile ?: $invoiceXmlFile;
        if ($primaryFile) {
            $sha256 = hash_file('sha256', $primaryFile->getRealPath()) ?: null;
            if (strtolower($primaryFile->getClientOriginalExtension()) === 'pdf') {
                $head = (string) @file_get_contents($primaryFile->getRealPath(), false, null, 0, 8);
                if ($head !== '' && ! str_starts_with($head, '%PDF-')) {
                    throw ValidationException::withMessages([
                        'pay_invoice_file' => 'El archivo PDF adjunto no tiene una estructura PDF válida (%PDF-).',
                    ]);
                }
                $summaryParts[] = 'PDF de Factura Electrónica adjunto';
            }
        }

        // ANTI-DUPLICACIÓN ESTRICTA (Clave 50d + Consecutivo + SHA-256 de archivo)
        $dupKey = StaffPayment::query()
            ->where('status', '!=', 'anulado')
            ->where('hacienda_electronic_invoice_key', $cleanKey)
            ->first();

        if ($dupKey) {
            throw ValidationException::withMessages([
                'hacienda_electronic_invoice_key' => sprintf(
                    'Factura electrónica duplicada: esta clave de 50 dígitos ya fue registrada en el pago %s (%s).',
                    $dupKey->voucher_number,
                    $dupKey->payment_date?->format('d/m/Y') ?? ''
                ),
            ]);
        }

        if ($cleanConsecutivo !== '') {
            $dupNum = StaffPayment::query()
                ->where('status', '!=', 'anulado')
                ->where('staff_member_id', $contract->staff_member_id)
                ->where('electronic_invoice_number', $cleanConsecutivo)
                ->first();

            if ($dupNum) {
                throw ValidationException::withMessages([
                    'hacienda_electronic_invoice_key' => sprintf(
                        'Factura electrónica duplicada: el consecutivo %s ya fue registrado para esta profesora en %s.',
                        $cleanConsecutivo,
                        $dupNum->voucher_number
                    ),
                ]);
            }
        }

        if ($sha256 !== null) {
            $dupHash = StaffPayment::query()
                ->where('status', '!=', 'anulado')
                ->where('electronic_invoice_sha256', $sha256)
                ->first();

            if ($dupHash) {
                throw ValidationException::withMessages([
                    'pay_invoice_file' => sprintf(
                        'Archivo de factura duplicado: exactamente este mismo archivo (SHA-256) ya fue adjuntado en el pago %s.',
                        $dupHash->voucher_number
                    ),
                ]);
            }
        }

        $summaryParts[] = 'Clave Hacienda 50d única';
        if ($cleanConsecutivo !== '') {
            $summaryParts[] = 'Consecutivo '.$cleanConsecutivo;
        }

        return [
            'hacienda_key' => $cleanKey,
            'invoice_number' => $cleanConsecutivo !== '' ? $cleanConsecutivo : null,
            'issuer_id' => $issuerId,
            'xml_total' => $xmlTotal,
            'sha256' => $sha256,
            'summary' => implode(' · ', $summaryParts),
        ];
    }

    /**
     * @return array{root_name: string, clave: string, consecutivo: string, issuer_id: string, total: ?float}
     */
    protected function parseAndValidateHaciendaXml(string $xmlContent): array
    {
        if (trim($xmlContent) === '') {
            throw ValidationException::withMessages([
                'pay_invoice_file' => 'El archivo XML de Factura Electrónica está vacío.',
            ]);
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent);
        libxml_clear_errors();

        if ($xml === false) {
            throw ValidationException::withMessages([
                'pay_invoice_file' => 'El archivo XML adjunto no es un XML válido de Factura Electrónica de Hacienda CR.',
            ]);
        }

        $rootName = (string) $xml->getName();
        $validRoots = ['FacturaElectronica', 'TiqueteElectronico', 'FacturaElectronicaCompra', 'FacturaElectronicaExportacion'];
        if (! in_array($rootName, $validRoots, true)) {
            throw ValidationException::withMessages([
                'pay_invoice_file' => sprintf(
                    'El XML adjunto (%s) no corresponde a un comprobante electrónico válido de Hacienda CR (se esperaba FacturaElectronica).',
                    $rootName
                ),
            ]);
        }

        $clave = preg_replace('/\D+/', '', $this->findFirstXmlTag($xml, 'Clave')) ?? '';
        if (strlen($clave) !== 50) {
            throw ValidationException::withMessages([
                'pay_invoice_file' => 'El archivo XML no contiene una etiqueta <Clave> válida de 50 dígitos de Hacienda CR.',
            ]);
        }

        $consecutivo = trim($this->findFirstXmlTag($xml, 'NumeroConsecutivo'));
        $issuerId = '';
        $emisorNodes = $xml->xpath('//*[local-name()="Emisor"]//*[local-name()="Identificacion"]/*[local-name()="Numero"]');
        if (is_array($emisorNodes) && isset($emisorNodes[0])) {
            $issuerId = trim((string) $emisorNodes[0]);
        }

        $totalStr = trim($this->findFirstXmlTag($xml, 'TotalComprobante'));
        $total = is_numeric($totalStr) ? round((float) $totalStr, 2) : null;

        return [
            'root_name' => $rootName,
            'clave' => $clave,
            'consecutivo' => $consecutivo,
            'issuer_id' => $issuerId,
            'total' => $total,
        ];
    }

    protected function findFirstXmlTag(\SimpleXMLElement $xml, string $localName): string
    {
        $nodes = $xml->xpath('//*[local-name()="'.$localName.'"]');
        if (is_array($nodes) && isset($nodes[0])) {
            return trim((string) $nodes[0]);
        }

        return '';
    }

    /**
     * @param  list<int>  $attendanceIds
     */
    public function recordPayment(
        StaffContract $contract,
        string $periodLabel,
        string $paymentDate,
        float $grossAmount,
        string $paymentMethod = 'transferencia',
        ?string $haciendaInvoiceKey = null,
        ?string $referenceNumber = null,
        ?string $notes = null,
        ?UploadedFile $invoiceFile = null,
        ?UploadedFile $invoiceXmlFile = null,
        bool $requireInvoiceFile = false,
        ?string $invoiceNumber = null,
        float $technicalHours = 0.0,
        ?float $technicalHourlyRate = null,
        int $softSkillsSessions = 0,
        ?float $softSkillsFlatRate = null,
        array $attendanceIds = [],
        ?string $periodStartDate = null,
        ?string $periodEndDate = null,
        float $validatedTechnicalHours = 0.0,
        float $projectedTechnicalHours = 0.0,
        int $projectedSoftSkillsSessions = 0
    ): StaffPayment {
        $calc = $this->calculatePaymentBreakdown($contract, $grossAmount);

        $invoiceMeta = [
            'hacienda_key' => null,
            'invoice_number' => null,
            'issuer_id' => null,
            'xml_total' => null,
            'sha256' => null,
            'summary' => null,
        ];

        if ($contract->hiring_regime === 'servicios_profesionales') {
            $invoiceMeta = $this->validateElectronicInvoice(
                contract: $contract,
                expectedNetAmount: $calc['net_amount'],
                haciendaInvoiceKey: $haciendaInvoiceKey,
                invoiceNumber: $invoiceNumber,
                invoiceFile: $invoiceFile,
                invoiceXmlFile: $invoiceXmlFile,
                requireInvoiceFile: $requireInvoiceFile
            );
        }

        return DB::transaction(function () use (
            $contract,
            $periodLabel,
            $paymentDate,
            $paymentMethod,
            $referenceNumber,
            $notes,
            $calc,
            $invoiceMeta,
            $invoiceFile,
            $invoiceXmlFile,
            $technicalHours,
            $technicalHourlyRate,
            $softSkillsSessions,
            $softSkillsFlatRate,
            $attendanceIds,
            $periodStartDate,
            $periodEndDate,
            $validatedTechnicalHours,
            $projectedTechnicalHours,
            $projectedSoftSkillsSessions
        ) {
            $member = $contract->staffMember()->firstOrFail();

            $invoiceAttachmentId = null;
            $invoiceXmlAttachmentId = null;

            if ($contract->hiring_regime === 'servicios_profesionales') {
                if ($invoiceFile) {
                    $docType = strtolower($invoiceFile->getClientOriginalExtension()) === 'xml'
                        ? 'factura_electronica_xml'
                        : 'factura_electronica_pdf';
                    $att = $this->attachmentService->store(
                        attachable: $member,
                        file: $invoiceFile,
                        documentType: $docType,
                        notes: 'Factura Electrónica CR '.$invoiceMeta['hacienda_key'].' ('.$periodLabel.')',
                        replaceExisting: false
                    );
                    $invoiceAttachmentId = $att->id;
                }

                if ($invoiceXmlFile) {
                    $xmlAtt = $this->attachmentService->store(
                        attachable: $member,
                        file: $invoiceXmlFile,
                        documentType: 'factura_electronica_xml',
                        notes: 'XML Factura Electrónica Hacienda CR '.$invoiceMeta['hacienda_key'].' ('.$periodLabel.')',
                        replaceExisting: false
                    );
                    $invoiceXmlAttachmentId = $xmlAtt->id;
                    if (! $invoiceAttachmentId) {
                        $invoiceAttachmentId = $xmlAtt->id;
                    }
                }
            }

            $payment = StaffPayment::create([
                'voucher_number' => StaffPayment::nextVoucherNumber(),
                'staff_member_id' => $contract->staff_member_id,
                'staff_contract_id' => $contract->id,
                'hiring_regime' => $contract->hiring_regime,
                'period_label' => $periodLabel,
                'period_start_date' => $periodStartDate ?: null,
                'period_end_date' => $periodEndDate ?: null,
                'payment_date' => $paymentDate,
                'gross_amount' => $calc['gross_amount'],
                'technical_hours' => $contract->hiring_regime === 'servicios_profesionales' ? round(max(0, $technicalHours), 2) : 0,
                'validated_technical_hours' => $contract->hiring_regime === 'servicios_profesionales' ? round(max(0, $validatedTechnicalHours), 2) : 0,
                'projected_technical_hours' => $contract->hiring_regime === 'servicios_profesionales' ? round(max(0, $projectedTechnicalHours), 2) : 0,
                'technical_hourly_rate' => $contract->hiring_regime === 'servicios_profesionales' && $technicalHours > 0
                    ? ($technicalHourlyRate ?? $contract->effectiveTechnicalHourlyRate())
                    : null,
                'soft_skills_sessions' => $contract->hiring_regime === 'servicios_profesionales' ? max(0, $softSkillsSessions) : 0,
                'projected_soft_skills_sessions' => $contract->hiring_regime === 'servicios_profesionales' ? max(0, $projectedSoftSkillsSessions) : 0,
                'soft_skills_flat_rate' => $contract->hiring_regime === 'servicios_profesionales' && $softSkillsSessions > 0
                    ? ($softSkillsFlatRate ?? $contract->effectiveSoftSkillsFlatRate())
                    : null,
                'ccss_deduction' => $calc['ccss_deduction'],
                'banco_popular_deduction' => $calc['banco_popular_deduction'],
                'income_tax_deduction' => $calc['income_tax_deduction'],
                'aguinaldo_provision' => $calc['aguinaldo_provision'],
                'vacation_provision' => $calc['vacation_provision'],
                'iva_amount' => $calc['iva_amount'],
                'hacienda_electronic_invoice_key' => $invoiceMeta['hacienda_key'],
                'electronic_invoice_number' => $invoiceMeta['invoice_number'],
                'electronic_invoice_attachment_id' => $invoiceAttachmentId,
                'electronic_invoice_xml_attachment_id' => $invoiceXmlAttachmentId,
                'electronic_invoice_sha256' => $invoiceMeta['sha256'],
                'electronic_invoice_issuer_id' => $invoiceMeta['issuer_id'],
                'electronic_invoice_total_xml' => $invoiceMeta['xml_total'],
                'electronic_invoice_validated_at' => $contract->hiring_regime === 'servicios_profesionales' ? now() : null,
                'electronic_invoice_validation_notes' => $invoiceMeta['summary'],
                'net_amount' => $calc['net_amount'],
                'payment_method' => $paymentMethod,
                'reference_number' => $referenceNumber,
                'status' => 'pagado',
                'notes' => $notes,
                'recorded_by' => Auth::id() ?? 1,
            ]);

            if (! empty($attendanceIds)) {
                StaffAttendance::query()
                    ->where('staff_member_id', $contract->staff_member_id)
                    ->where('validation_status', 'validada')
                    ->whereNull('staff_payment_id')
                    ->whereIn('id', $attendanceIds)
                    ->update(['staff_payment_id' => $payment->id]);
            }

            AuditService::log(
                event: 'staff.payment_recorded',
                module: 'personal',
                auditable: $payment,
                newValues: $payment->only([
                    'voucher_number',
                    'hiring_regime',
                    'gross_amount',
                    'technical_hours',
                    'soft_skills_sessions',
                    'net_amount',
                    'hacienda_electronic_invoice_key',
                    'electronic_invoice_number',
                    'electronic_invoice_attachment_id',
                ])
            );

            return $payment;
        });
    }
}
