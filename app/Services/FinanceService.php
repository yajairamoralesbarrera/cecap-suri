<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\FeeCharge;
use App\Models\FinancialLedgerEntry;
use App\Models\InstitutionSetting;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanceService
{
    public function scholarshipApprovalThreshold(): float
    {
        return InstitutionSetting::current()->scholarshipApprovalThreshold();
    }

    public function userCanAuthorizeHighScholarship(?User $user = null): bool
    {
        $actor = $user ?? Auth::user();

        return $actor instanceof User && $actor->hasAnyRole(['direccion', 'super_admin']);
    }

    public function effectiveScholarshipPercent(Enrollment $enrollment, string $discountType, float $discountValue): float
    {
        if ($discountType === 'porcentaje') {
            return round($discountValue, 2);
        }

        $totalGross = (float) $enrollment->feeCharges()->sum('gross_amount');
        if ($totalGross <= 0) {
            $edition = $enrollment->edition;
            if ($edition) {
                $totalGross = (float) $edition->enrollment_fee + ((float) $edition->monthly_fee * max(1, (int) $edition->installments_count));
            }
        }

        if ($totalGross <= 0) {
            return 0.0;
        }

        return round(min(100.0, ($discountValue / $totalGross) * 100), 2);
    }

    public function requiresDirectionApproval(Enrollment $enrollment, string $discountType, float $discountValue): bool
    {
        return $this->effectiveScholarshipPercent($enrollment, $discountType, $discountValue) >= $this->scholarshipApprovalThreshold();
    }

    public function lateFeePercent(): float
    {
        return InstitutionSetting::current()->lateFeePercent();
    }

    public function monthlyDueDay(): int
    {
        return InstitutionSetting::current()->monthlyDueDay();
    }

    /**
     * Aplica el recargo de morosidad (por defecto 10%) UNA SOLA VEZ sobre cada mensualidad vencida.
     * Nunca altera gross_amount ni vuelve a recargar un cargo ya marcado con late_fee_applied_at.
     */
    public function applyOverdueLateFees(?int $studentId = null): int
    {
        $percent = $this->lateFeePercent();
        if ($percent <= 0) {
            return 0;
        }

        $today = now()->toDateString();
        $userId = Auth::id() ?? 1;

        $candidateIds = FeeCharge::query()
            ->where('charge_type', 'mensualidad')
            ->whereIn('status', ['pendiente', 'parcial'])
            ->whereNull('late_fee_applied_at')
            ->whereDate('due_date', '<', $today)
            ->when($studentId !== null, fn ($q) => $q->where('student_id', $studentId))
            ->pluck('id');

        if ($candidateIds->isEmpty()) {
            return 0;
        }

        $appliedCount = 0;

        DB::transaction(function () use ($candidateIds, $percent, $userId, &$appliedCount): void {
            $charges = FeeCharge::query()
                ->whereIn('id', $candidateIds)
                ->lockForUpdate()
                ->get();

            foreach ($charges as $charge) {
                // Garantía estricta: UNA SOLA VEZ por mes vencido
                if ($charge->late_fee_applied_at !== null || ! in_array($charge->status, ['pendiente', 'parcial'], true)) {
                    continue;
                }

                $overdueBase = $charge->balance;
                if ($overdueBase <= 0) {
                    continue;
                }

                $surcharge = round($overdueBase * ($percent / 100), 2);
                if ($surcharge <= 0) {
                    continue;
                }

                $baseNet = round(max(0.0, (float) $charge->gross_amount - (float) $charge->scholarship_discount), 2);
                $newNet = round($baseNet + $surcharge, 2);

                $charge->update([
                    'late_fee_amount' => $surcharge,
                    'late_fee_percent_applied' => $percent,
                    'late_fee_applied_at' => now(),
                    'net_amount' => $newNet,
                ]);

                $this->recordLedger(
                    'recargo_mora',
                    $surcharge,
                    sprintf('Recargo único por morosidad (%s%%) — %s', rtrim(rtrim(number_format($percent, 2), '0'), '.'), $charge->concept),
                    $charge->student_id,
                    $charge->enrollment_id,
                    $charge->id,
                    null,
                    $userId
                );

                AuditService::log(
                    event: 'finance.late_fee_applied',
                    module: 'finanzas',
                    auditable: $charge,
                    oldValues: ['late_fee_amount' => 0, 'net_amount' => $baseNet],
                    newValues: [
                        'late_fee_percent_applied' => $percent,
                        'late_fee_amount' => $surcharge,
                        'net_amount' => $newNet,
                    ],
                    reason: sprintf('Recargo único por mes vencido (%s%%)', rtrim(rtrim(number_format($percent, 2), '0'), '.'))
                );

                $appliedCount++;
            }
        });

        return $appliedCount;
    }

    public function generateFeePlanForEnrollment(Enrollment $enrollment, ?int $payerId = null): array
    {
        $edition = $enrollment->edition()->with('course')->firstOrFail();
        $student = $enrollment->student()->with('sponsorPayer')->first();
        $effectivePayerId = $payerId ?? $student?->sponsor_payer_id;
        $created = [];
        $userId = Auth::id() ?? $enrollment->created_by ?? 1;
        $monthlyDueDay = $this->monthlyDueDay();

        DB::transaction(function () use ($enrollment, $edition, $effectivePayerId, $userId, $monthlyDueDay, &$created): void {
            if ((float) $edition->enrollment_fee > 0) {
                $charge = FeeCharge::create([
                    'enrollment_id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'payer_id' => $effectivePayerId,
                    'concept' => 'Matrícula — '.$edition->name,
                    'charge_type' => 'matricula',
                    'installment_number' => 0,
                    'due_date' => now()->toDateString(),
                    'gross_amount' => $edition->enrollment_fee,
                    'scholarship_discount' => 0,
                    'late_fee_amount' => 0,
                    'net_amount' => $edition->enrollment_fee,
                    'paid_amount' => 0,
                    'status' => 'pendiente',
                    'created_by' => $userId,
                ]);
                $this->recordLedger('cargo', (float) $charge->gross_amount, 'Cargo de matrícula '.$edition->code, $enrollment->student_id, $enrollment->id, $charge->id, null, $userId);
                $created[] = $charge;
            }

            $installments = max(1, (int) $edition->installments_count);
            if ((float) $edition->monthly_fee > 0) {
                $startDate = ($edition->start_date ?? now())->copy();
                $baseMonth = $startDate->copy()->startOfMonth();
                // Si el curso inicia después del día de vencimiento configurado (ej. día 27 > día 15),
                // la primera mensualidad vence el día configurado del mes siguiente y nunca retroactivamente.
                if ($startDate->day > $monthlyDueDay) {
                    $baseMonth->addMonthNoOverflow();
                }

                for ($i = 1; $i <= $installments; $i++) {
                    $dueDate = $baseMonth->copy()->addMonthsNoOverflow($i - 1);
                    $dueDate->day(min($monthlyDueDay, $dueDate->daysInMonth));

                    $charge = FeeCharge::create([
                        'enrollment_id' => $enrollment->id,
                        'student_id' => $enrollment->student_id,
                        'payer_id' => $effectivePayerId,
                        'concept' => sprintf('Mensualidad %d/%d — %s', $i, $installments, $edition->name),
                        'charge_type' => 'mensualidad',
                        'installment_number' => $i,
                        'due_date' => $dueDate->toDateString(),
                        'gross_amount' => $edition->monthly_fee,
                        'scholarship_discount' => 0,
                        'late_fee_amount' => 0,
                        'net_amount' => $edition->monthly_fee,
                        'paid_amount' => 0,
                        'status' => 'pendiente',
                        'created_by' => $userId,
                    ]);
                    $this->recordLedger('cargo', (float) $charge->gross_amount, $charge->concept, $enrollment->student_id, $enrollment->id, $charge->id, null, $userId);
                    $created[] = $charge;
                }
            }
        });

        if ($student && (float) $student->scholarship_percent > 0 && ! empty($created)) {
            $sponsorLabel = $student->sponsorPayer?->full_name;
            $scholName = $sponsorLabel ? 'Beca Admisiones — '.$sponsorLabel : 'Beca Admisiones';
            $this->applyScholarship(
                enrollment: $enrollment,
                name: $scholName,
                discountType: 'porcentaje',
                discountValue: (float) $student->scholarship_percent,
                payerId: $effectivePayerId,
                reason: $student->scholarship_notes ?: 'Beca configurada en expediente de Admisiones'
            );
        }

        return $created;
    }

    /**
     * @return array{pending_direction_approval: bool, threshold: float}
     */
    public function syncStudentSponsorAndScholarship(Student $student, ?Enrollment $specificEnrollment = null, ?string $reason = null): array
    {
        $student->loadMissing('sponsorPayer');
        $payerId = $student->sponsor_payer_id;
        $percent = round((float) ($student->scholarship_percent ?? 0), 2);
        $threshold = $this->scholarshipApprovalThreshold();
        $needsDirectionApproval = $percent >= $threshold;
        $canAuthorize = $this->userCanAuthorizeHighScholarship();
        $pendingApprovalTriggered = false;

        $sponsorLabel = $student->sponsorPayer?->full_name;
        $scholName = $sponsorLabel ? 'Beca Admisiones — '.$sponsorLabel : 'Beca Admisiones';

        $enrollments = $specificEnrollment
            ? collect([$specificEnrollment])
            : $student->enrollments()->whereIn('status', ['confirmada', 'en_curso'])->get();

        foreach ($enrollments as $enr) {
            // Si la matrícula aún no tiene plan de cobro (ej. preinscrita), se aplicará automáticamente al confirmarse
            if (! $enr->feeCharges()->exists()) {
                continue;
            }

            // Actualizar pagador en cargos pendientes/parciales/exonerados
            $enr->feeCharges()
                ->whereIn('status', ['pendiente', 'parcial', 'exonerado'])
                ->update(['payer_id' => $payerId]);

            $existingAdmSchol = $enr->scholarships()
                ->where('status', 'activa')
                ->where('name', 'LIKE', 'Beca Admisiones%')
                ->first();

            $existingPendingAdmSchol = $enr->scholarships()
                ->where('status', 'pendiente_autorizacion')
                ->where('name', 'LIKE', 'Beca Admisiones%')
                ->first();

            if ($percent > 0) {
                if ($needsDirectionApproval && ! $canAuthorize) {
                    $pendingApprovalTriggered = true;
                    $userId = Auth::id() ?? 1;
                    if ($existingPendingAdmSchol) {
                        $existingPendingAdmSchol->update([
                            'name' => $scholName,
                            'payer_id' => $payerId,
                            'discount_value' => $percent,
                            'reason' => $reason ?: ($student->scholarship_notes ?: $existingPendingAdmSchol->reason),
                            'requested_by' => $userId,
                            'requested_at' => now(),
                        ]);
                    } else {
                        $this->applyScholarship(
                            enrollment: $enr,
                            name: $scholName,
                            discountType: 'porcentaje',
                            discountValue: $percent,
                            payerId: $payerId,
                            reason: $reason ?: ($student->scholarship_notes ?: 'Solicitada desde Admisiones')
                        );
                    }
                    continue;
                }

                // Si había una pendiente y ahora Dirección/SuperAdmin guarda o el % bajó del umbral, cerrarla
                if ($existingPendingAdmSchol) {
                    $existingPendingAdmSchol->update(['status' => 'inactiva']);
                }

                if (! $existingAdmSchol) {
                    $this->applyScholarship(
                        enrollment: $enr,
                        name: $scholName,
                        discountType: 'porcentaje',
                        discountValue: $percent,
                        payerId: $payerId,
                        reason: $reason ?: ($student->scholarship_notes ?: 'Asignada en Admisiones')
                    );
                } else {
                    $existingAdmSchol->update([
                        'name' => $scholName,
                        'payer_id' => $payerId,
                        'discount_value' => $percent,
                        'reason' => $reason ?: ($student->scholarship_notes ?: $existingAdmSchol->reason),
                        'approved_by' => Auth::id() ?? $existingAdmSchol->approved_by,
                        'approved_at' => now(),
                    ]);

                    // Recalcular limpiamente desde monto bruto (nunca altera gross_amount ni duplica descuento)
                    foreach ($enr->feeCharges()->whereIn('status', ['pendiente', 'parcial', 'exonerado'])->get() as $charge) {
                        $gross = (float) $charge->gross_amount;
                        $lateFee = (float) ($charge->late_fee_amount ?? 0);
                        $discount = round($gross * ($percent / 100), 2);
                        $newNet = round(max(0.0, $gross - $discount) + $lateFee, 2);
                        $newStatus = $newNet <= (float) $charge->paid_amount
                            ? ($newNet == 0.0 ? 'exonerado' : 'pagado')
                            : ((float) $charge->paid_amount > 0 ? 'parcial' : 'pendiente');

                        $charge->update([
                            'scholarship_discount' => $discount,
                            'net_amount' => $newNet,
                            'payer_id' => $payerId,
                            'status' => $newStatus,
                        ]);
                    }
                }
            } else {
                if ($existingPendingAdmSchol) {
                    $existingPendingAdmSchol->update(['status' => 'inactiva']);
                }
                if ($existingAdmSchol) {
                    $existingAdmSchol->update(['status' => 'inactiva']);
                    foreach ($enr->feeCharges()->whereIn('status', ['pendiente', 'parcial', 'exonerado'])->get() as $charge) {
                        $gross = (float) $charge->gross_amount;
                        $lateFee = (float) ($charge->late_fee_amount ?? 0);
                        $newNet = round($gross + $lateFee, 2);
                        $newStatus = $newNet <= (float) $charge->paid_amount
                            ? 'pagado'
                            : ((float) $charge->paid_amount > 0 ? 'parcial' : 'pendiente');

                        $charge->update([
                            'scholarship_discount' => 0,
                            'net_amount' => $newNet,
                            'payer_id' => $payerId,
                            'status' => $newStatus,
                        ]);
                    }
                }
            }
        }

        return [
            'pending_direction_approval' => $pendingApprovalTriggered || ($percent > 0 && $needsDirectionApproval && ! $canAuthorize),
            'threshold' => $threshold,
        ];
    }

    /**
     * Apply scholarship (0-100% or fixed amount) WITHOUT altering gross_amount.
     * Scholarships >= institution threshold require Direction / Super Admin authorization.
     */
    public function applyScholarship(
        Enrollment $enrollment,
        string $name,
        string $discountType,
        float $discountValue,
        ?int $payerId = null,
        ?string $reason = null,
        ?User $actor = null
    ): Scholarship {
        if ($discountType === 'porcentaje' && ($discountValue < 0 || $discountValue > 100)) {
            throw ValidationException::withMessages(['discount_value' => 'El porcentaje de beca debe estar entre 0% y 100%.']);
        }
        if ($discountValue < 0) {
            throw ValidationException::withMessages(['discount_value' => 'El monto de beca no puede ser negativo.']);
        }

        $effectiveActor = $actor ?? Auth::user();
        $requiresDirection = $this->requiresDirectionApproval($enrollment, $discountType, $discountValue);
        $canAuthorize = $this->userCanAuthorizeHighScholarship($effectiveActor);
        $threshold = $this->scholarshipApprovalThreshold();

        return DB::transaction(function () use ($enrollment, $name, $discountType, $discountValue, $payerId, $reason, $effectiveActor, $requiresDirection, $canAuthorize, $threshold): Scholarship {
            $userId = $effectiveActor?->id ?? Auth::id() ?? 1;

            if ($requiresDirection && ! $canAuthorize) {
                $scholarship = Scholarship::create([
                    'enrollment_id' => $enrollment->id,
                    'payer_id' => $payerId,
                    'name' => $name,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'reason' => $reason,
                    'status' => 'pendiente_autorizacion',
                    'requested_by' => $userId,
                    'requested_at' => now(),
                    'approved_by' => null,
                    'approved_at' => null,
                ]);

                AuditService::log(
                    event: 'finance.scholarship_pending_direction_approval',
                    module: 'finanzas',
                    auditable: $scholarship,
                    newValues: [
                        'name' => $name,
                        'discount_type' => $discountType,
                        'discount_value' => $discountValue,
                        'threshold_percent' => $threshold,
                        'status' => 'pendiente_autorizacion',
                    ],
                    reason: $reason ?: sprintf('Requiere autorización de Dirección (umbral ≥ %s%%)', $threshold)
                );

                return $scholarship;
            }

            $scholarship = Scholarship::create([
                'enrollment_id' => $enrollment->id,
                'payer_id' => $payerId,
                'name' => $name,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'reason' => $reason,
                'status' => 'activa',
                'requested_by' => $userId,
                'requested_at' => now(),
                'approved_by' => $userId,
                'approved_at' => now(),
            ]);

            $this->applyScholarshipDiscountToCharges($enrollment, $scholarship, $userId);

            AuditService::log(
                event: 'finance.scholarship_applied',
                module: 'finanzas',
                auditable: $scholarship,
                newValues: [
                    'name' => $name,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'authorized_by_direction' => $requiresDirection,
                ],
                reason: $reason
            );

            return $scholarship;
        });
    }

    public function approvePendingScholarship(Scholarship $scholarship, User $actor, ?string $notes = null): Scholarship
    {
        $threshold = $this->scholarshipApprovalThreshold();
        if (! $this->userCanAuthorizeHighScholarship($actor)) {
            throw ValidationException::withMessages([
                'scholarship' => sprintf('Solo Dirección o Super Administrador puede autorizar becas mayores o iguales al %s%%.', rtrim(rtrim(number_format($threshold, 2), '0'), '.')),
            ]);
        }

        if ($scholarship->status !== 'pendiente_autorizacion') {
            throw ValidationException::withMessages([
                'scholarship' => 'Esta beca no se encuentra pendiente de autorización.',
            ]);
        }

        return DB::transaction(function () use ($scholarship, $actor, $notes): Scholarship {
            $enrollment = $scholarship->enrollment()->with('student')->firstOrFail();

            // Si es una Beca Admisiones y ya había otra Beca Admisiones activa, reemplazarla limpiamente sin duplicar descuento
            $recalculateFromGross = false;
            if (str_starts_with((string) $scholarship->name, 'Beca Admisiones')) {
                $existingActiveAdm = $enrollment->scholarships()
                    ->where('status', 'activa')
                    ->where('name', 'LIKE', 'Beca Admisiones%')
                    ->where('id', '!=', $scholarship->id)
                    ->get();
                if ($existingActiveAdm->isNotEmpty()) {
                    $existingActiveAdm->each->update(['status' => 'inactiva']);
                    $recalculateFromGross = true;
                }
            }

            $finalReason = trim(collect([$scholarship->reason, $notes ? 'Autorización Dirección: '.trim($notes) : null])->filter()->implode(' | '));

            $scholarship->update([
                'status' => 'activa',
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'reason' => $finalReason !== '' ? $finalReason : $scholarship->reason,
            ]);

            $this->applyScholarshipDiscountToCharges($enrollment, $scholarship, $actor->id, $recalculateFromGross);

            // Sincronizar en el expediente de la alumna si es beca porcentual
            if ($enrollment->student && $scholarship->discount_type === 'porcentaje') {
                $enrollment->student->update([
                    'scholarship_percent' => (float) $scholarship->discount_value,
                    'sponsor_payer_id' => $scholarship->payer_id ?? $enrollment->student->sponsor_payer_id,
                    'updated_by' => $actor->id,
                ]);
            }

            AuditService::log(
                event: 'finance.scholarship_approved_by_direction',
                module: 'finanzas',
                auditable: $scholarship,
                oldValues: ['status' => 'pendiente_autorizacion'],
                newValues: ['status' => 'activa', 'approved_by' => $actor->id, 'discount_value' => $scholarship->discount_value],
                reason: $notes ?: 'Autorizada por Dirección'
            );

            return $scholarship->fresh(['enrollment.student', 'payer', 'requester', 'approver']);
        });
    }

    public function rejectPendingScholarship(Scholarship $scholarship, User $actor, string $reason): Scholarship
    {
        if (! $this->userCanAuthorizeHighScholarship($actor)) {
            throw ValidationException::withMessages([
                'scholarship' => 'Solo Dirección o Super Administrador puede rechazar solicitudes de beca de alto porcentaje.',
            ]);
        }

        if ($scholarship->status !== 'pendiente_autorizacion') {
            throw ValidationException::withMessages([
                'scholarship' => 'Esta beca no se encuentra pendiente de autorización.',
            ]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'scholarship_reject_reason' => 'Debe indicar el motivo del rechazo para auditoría.',
            ]);
        }

        $scholarship->update([
            'status' => 'rechazada',
            'rejection_reason' => trim($reason),
            'approved_by' => $actor->id,
            'approved_at' => now(),
        ]);

        AuditService::log(
            event: 'finance.scholarship_rejected_by_direction',
            module: 'finanzas',
            auditable: $scholarship,
            oldValues: ['status' => 'pendiente_autorizacion'],
            newValues: ['status' => 'rechazada', 'rejection_reason' => trim($reason)],
            reason: trim($reason)
        );

        return $scholarship->fresh();
    }

    protected function applyScholarshipDiscountToCharges(
        Enrollment $enrollment,
        Scholarship $scholarship,
        int $userId,
        bool $recalculateFromGross = false
    ): void {
        $discountType = (string) $scholarship->discount_type;
        $discountValue = (float) $scholarship->discount_value;
        $payerId = $scholarship->payer_id;
        $name = (string) $scholarship->name;

        $statuses = $recalculateFromGross ? ['pendiente', 'parcial', 'exonerado'] : ['pendiente', 'parcial'];
        $charges = $enrollment->feeCharges()->whereIn('status', $statuses)->get();
        $remainingFixed = $discountType === 'monto_fijo' ? $discountValue : 0.0;

        foreach ($charges as $charge) {
            $gross = (float) $charge->gross_amount;
            $baseExistingDiscount = $recalculateFromGross ? 0.0 : (float) $charge->scholarship_discount;

            if ($discountType === 'porcentaje') {
                $discount = round($gross * ($discountValue / 100), 2);
            } else {
                $availableForDiscount = max(0.0, $gross - $baseExistingDiscount);
                $discount = round(min($availableForDiscount, $remainingFixed), 2);
                $remainingFixed = round(max(0.0, $remainingFixed - $discount), 2);
            }

            if ($discount <= 0 && ! $recalculateFromGross) {
                continue;
            }

            $newTotalDiscount = round(min($gross, $baseExistingDiscount + $discount), 2);
            $lateFee = (float) ($charge->late_fee_amount ?? 0);
            $newNet = round(max(0.0, $gross - $newTotalDiscount) + $lateFee, 2);
            $newStatus = $newNet <= (float) $charge->paid_amount
                ? ($newNet == 0.0 ? 'exonerado' : 'pagado')
                : ((float) $charge->paid_amount > 0 ? 'parcial' : 'pendiente');

            // gross_amount is NEVER modified!
            $charge->update([
                'scholarship_discount' => $newTotalDiscount,
                'net_amount' => $newNet,
                'payer_id' => $payerId ?? $charge->payer_id,
                'status' => $newStatus,
            ]);

            if ($discount > 0) {
                $this->recordLedger('beca', -$discount, 'Beca aplicada: '.$name, $enrollment->student_id, $enrollment->id, $charge->id, null, $userId);
            }
        }
    }

    /**
     * Open charges for a student ordered strictly by payment priority:
     * 1) Matrícula first, 2) Oldest mensualidad (due_date ASC, installment_number ASC).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, FeeCharge>
     */
    public function openChargesInPriorityOrder(int $studentId)
    {
        return FeeCharge::query()
            ->where('student_id', $studentId)
            ->whereIn('status', ['pendiente', 'parcial'])
            ->orderByRaw("CASE WHEN charge_type = 'matricula' THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->orderBy('installment_number')
            ->orderBy('id')
            ->get();
    }

    /**
     * Distribute a total payment amount automatically by strict priority:
     * Matrícula first, then oldest Mensualidad(es).
     *
     * @return array<int, string>
     */
    public function distributeAmountByPriority(Student $student, float $totalAmount): array
    {
        $remaining = round(max(0.0, $totalAmount), 2);
        $allocations = [];

        foreach ($this->openChargesInPriorityOrder($student->id) as $charge) {
            $balance = $charge->balance;
            if ($remaining <= 0 || $balance <= 0) {
                $allocations[$charge->id] = '0';

                continue;
            }

            $applied = round(min($remaining, $balance), 2);
            $allocations[$charge->id] = (string) $applied;
            $remaining = round(max(0.0, $remaining - $applied), 2);
        }

        return $allocations;
    }

    /**
     * Register a payment receipt (REC-YYYY-NNNNN) supporting partial and multi-charge allocations.
     * Strictly enforces payment priority per enrollment: Matrícula first, then oldest Mensualidad.
     *
     * @param  array<int, float>  $allocationsByChargeId  [fee_charge_id => amount]
     */
    public function recordPayment(
        Student $student,
        array $allocationsByChargeId,
        string $paymentMethod,
        ?int $payerId = null,
        ?int $enrollmentId = null,
        ?string $referenceNumber = null,
        ?string $notes = null,
        ?string $paidAt = null,
        ?string $importSource = null,
        ?string $externalReference = null
    ): PaymentReceipt {
        $cleanAllocations = [];
        foreach ($allocationsByChargeId as $chargeId => $amount) {
            $amt = round((float) $amount, 2);
            if ($amt > 0) {
                $cleanAllocations[(int) $chargeId] = $amt;
            }
        }

        if (empty($cleanAllocations)) {
            throw ValidationException::withMessages(['allocations' => 'Debe indicar al menos un monto de abono mayor a ₡0.']);
        }

        if (filled($externalReference)) {
            $alreadyImported = PaymentReceipt::query()
                ->where('status', 'emitido')
                ->where('external_reference', $externalReference)
                ->exists();

            if ($alreadyImported) {
                throw ValidationException::withMessages([
                    'external_reference' => 'Esta transacción externa ya fue importada anteriormente (protección anti-duplicados).',
                ]);
            }
        }

        return DB::transaction(function () use ($student, $cleanAllocations, $paymentMethod, $payerId, $enrollmentId, $referenceNumber, $notes, $paidAt, $importSource, $externalReference): PaymentReceipt {
            $userId = Auth::id() ?? 1;
            $total = 0.0;
            $charges = FeeCharge::query()->whereIn('id', array_keys($cleanAllocations))->lockForUpdate()->get()->keyBy('id');

            foreach ($cleanAllocations as $chargeId => $amount) {
                $charge = $charges->get($chargeId);
                if (! $charge || (int) $charge->student_id !== (int) $student->id) {
                    throw ValidationException::withMessages(['allocations' => 'Cargo inválido para la alumna seleccionada.']);
                }
                if ($amount > $charge->balance + 0.01) {
                    throw ValidationException::withMessages(['allocations' => sprintf('El abono de ₡%s supera el saldo pendiente de "%s".', number_format($amount, 2), $charge->concept)]);
                }
                $total = round($total + $amount, 2);
            }

            // Validación estricta de prelación por matrícula/curso:
            // 1. Primero se cancela la Matrícula completa; 2. Luego la Mensualidad más antigua.
            $touchedEnrollmentIds = $charges->pluck('enrollment_id')->filter()->unique()->values();
            if ($touchedEnrollmentIds->isNotEmpty()) {
                $allOpenByEnrollment = FeeCharge::query()
                    ->where('student_id', $student->id)
                    ->whereIn('enrollment_id', $touchedEnrollmentIds)
                    ->whereIn('status', ['pendiente', 'parcial'])
                    ->orderByRaw("CASE WHEN charge_type = 'matricula' THEN 0 ELSE 1 END")
                    ->orderBy('due_date')
                    ->orderBy('installment_number')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->groupBy('enrollment_id');

                foreach ($allOpenByEnrollment as $enrCharges) {
                    $firstUnpaidPrior = null;
                    foreach ($enrCharges as $orderedCharge) {
                        $paidInThisReceipt = $cleanAllocations[$orderedCharge->id] ?? 0.0;
                        $remainingAfterReceipt = round(max(0.0, $orderedCharge->balance - $paidInThisReceipt), 2);

                        if ($paidInThisReceipt > 0 && $firstUnpaidPrior !== null) {
                            if ($firstUnpaidPrior->charge_type === 'matricula') {
                                throw ValidationException::withMessages([
                                    'allocations' => sprintf(
                                        'Orden de prelación: los pagos deben aplicarse primero a la Matrícula ("%s", saldo ₡%s) antes de abonar a "%s".',
                                        $firstUnpaidPrior->concept,
                                        number_format($firstUnpaidPrior->balance, 2),
                                        $orderedCharge->concept
                                    ),
                                ]);
                            }

                            throw ValidationException::withMessages([
                                'allocations' => sprintf(
                                    'Orden de prelación: debe cancelar primero la mensualidad más antigua ("%s", vence %s, saldo ₡%s) antes de abonar a "%s".',
                                    $firstUnpaidPrior->concept,
                                    $firstUnpaidPrior->due_date?->format('d/m/Y') ?? '—',
                                    number_format($firstUnpaidPrior->balance, 2),
                                    $orderedCharge->concept
                                ),
                            ]);
                        }

                        if ($remainingAfterReceipt > 0.01 && $firstUnpaidPrior === null) {
                            $firstUnpaidPrior = $orderedCharge;
                        }
                    }
                }
            }

            // Ordenar las aplicaciones del recibo siempre: Matrícula primero, luego mensualidad más antigua
            $orderedCharges = $charges->sort(function (FeeCharge $a, FeeCharge $b): int {
                $pa = $a->charge_type === 'matricula' ? 0 : 1;
                $pb = $b->charge_type === 'matricula' ? 0 : 1;
                if ($pa !== $pb) {
                    return $pa <=> $pb;
                }
                $da = $a->due_date?->toDateString() ?? '9999-12-31';
                $db = $b->due_date?->toDateString() ?? '9999-12-31';
                if ($da !== $db) {
                    return $da <=> $db;
                }
                if ((int) $a->installment_number !== (int) $b->installment_number) {
                    return (int) $a->installment_number <=> (int) $b->installment_number;
                }

                return $a->id <=> $b->id;
            });

            $receipt = PaymentReceipt::create([
                'receipt_number' => PaymentReceipt::nextReceiptNumber(),
                'student_id' => $student->id,
                'enrollment_id' => $enrollmentId ?? $orderedCharges->first()?->enrollment_id,
                'payer_id' => $payerId,
                'payment_method' => $paymentMethod,
                'reference_number' => $referenceNumber,
                'import_source' => $importSource,
                'external_reference' => $externalReference,
                'total_amount' => $total,
                'paid_at' => $paidAt ? \Illuminate\Support\Carbon::parse($paidAt) : now(),
                'status' => 'emitido',
                'notes' => $notes,
                'cashier_id' => $userId,
            ]);

            foreach ($orderedCharges as $charge) {
                $amount = $cleanAllocations[$charge->id];
                PaymentAllocation::create([
                    'payment_receipt_id' => $receipt->id,
                    'fee_charge_id' => $charge->id,
                    'amount' => $amount,
                ]);

                $newPaid = round((float) $charge->paid_amount + $amount, 2);
                $newStatus = $newPaid >= (float) $charge->net_amount ? 'pagado' : 'parcial';

                $charge->update([
                    'paid_amount' => $newPaid,
                    'status' => $newStatus,
                ]);

                $this->recordLedger('pago', -$amount, 'Recibo '.$receipt->receipt_number.' — '.$charge->concept, $student->id, $charge->enrollment_id, $charge->id, $receipt->id, $userId);
            }

            AuditService::log(
                event: 'finance.receipt_issued',
                module: 'finanzas',
                auditable: $receipt,
                newValues: array_filter([
                    'receipt_number' => $receipt->receipt_number,
                    'total_amount' => $total,
                    'payment_method' => $paymentMethod,
                    'import_source' => $importSource,
                    'external_reference' => $externalReference,
                ], fn ($v) => $v !== null)
            );

            return $receipt->load('allocations.charge', 'student', 'payer', 'cashier');
        });
    }

    /**
     * Void a payment receipt STRICTLY via reversal (never deletes the original receipt or ledger).
     */
    public function reverseReceipt(PaymentReceipt $receipt, string $reason): PaymentReceipt
    {
        if ($receipt->status === 'reversado') {
            throw ValidationException::withMessages(['reversal_reason' => 'Este recibo ya fue reversado previamente.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reversal_reason' => 'Debe indicar un motivo formal para reversar el recibo.']);
        }

        return DB::transaction(function () use ($receipt, $reason): PaymentReceipt {
            $userId = Auth::id() ?? 1;
            $receipt->load('allocations.charge');

            $reversal = PaymentReceipt::create([
                'receipt_number' => PaymentReceipt::nextReceiptNumber(),
                'student_id' => $receipt->student_id,
                'enrollment_id' => $receipt->enrollment_id,
                'payer_id' => $receipt->payer_id,
                'payment_method' => $receipt->payment_method,
                'reference_number' => 'REV-'.$receipt->receipt_number,
                'total_amount' => -abs((float) $receipt->total_amount),
                'paid_at' => now(),
                'status' => 'reversado',
                'reversal_reason' => $reason,
                'notes' => 'Reverso del recibo '.$receipt->receipt_number,
                'cashier_id' => $userId,
            ]);

            $receipt->update([
                'status' => 'reversado',
                'reversed_by_receipt_id' => $reversal->id,
                'reversal_reason' => $reason,
            ]);

            foreach ($receipt->allocations as $allocation) {
                $charge = FeeCharge::query()->lockForUpdate()->find($allocation->fee_charge_id);
                if (! $charge) {
                    continue;
                }

                $newPaid = round(max(0.0, (float) $charge->paid_amount - (float) $allocation->amount), 2);
                $newStatus = $newPaid <= 0 ? 'pendiente' : ($newPaid >= (float) $charge->net_amount ? 'pagado' : 'parcial');

                $charge->update([
                    'paid_amount' => $newPaid,
                    'status' => $newStatus,
                ]);

                $this->recordLedger('reverso', (float) $allocation->amount, 'Reverso de '.$receipt->receipt_number.': '.$reason, $receipt->student_id, $charge->enrollment_id, $charge->id, $reversal->id, $userId);
            }

            AuditService::log(
                event: 'finance.receipt_reversed',
                module: 'finanzas',
                auditable: $receipt,
                oldValues: ['status' => 'emitido'],
                newValues: ['status' => 'reversado', 'reversal_receipt' => $reversal->receipt_number],
                reason: $reason
            );

            return $reversal;
        });
    }

    protected function recordLedger(
        string $type,
        float $amount,
        string $description,
        ?int $studentId,
        ?int $enrollmentId,
        ?int $feeChargeId,
        ?int $paymentReceiptId,
        int $userId
    ): FinancialLedgerEntry {
        return FinancialLedgerEntry::create([
            'entry_code' => FinancialLedgerEntry::nextEntryCode(),
            'student_id' => $studentId,
            'enrollment_id' => $enrollmentId,
            'fee_charge_id' => $feeChargeId,
            'payment_receipt_id' => $paymentReceiptId,
            'entry_type' => $type,
            'amount' => $amount,
            'description' => $description,
            'recorded_by' => $userId,
            'created_at' => now(),
        ]);
    }
}
