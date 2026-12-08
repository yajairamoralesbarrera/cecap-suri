<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffPayment extends Model
{
    use PreventsPhysicalDeletion;

    protected $fillable = [
        'voucher_number',
        'staff_member_id',
        'staff_contract_id',
        'hiring_regime',
        'period_label',
        'period_start_date',
        'period_end_date',
        'payment_date',
        'gross_amount',
        'technical_hours',
        'validated_technical_hours',
        'projected_technical_hours',
        'technical_hourly_rate',
        'soft_skills_sessions',
        'projected_soft_skills_sessions',
        'soft_skills_flat_rate',
        'ccss_deduction',
        'banco_popular_deduction',
        'income_tax_deduction',
        'aguinaldo_provision',
        'vacation_provision',
        'iva_amount',
        'hacienda_electronic_invoice_key',
        'electronic_invoice_number',
        'electronic_invoice_attachment_id',
        'electronic_invoice_xml_attachment_id',
        'electronic_invoice_sha256',
        'electronic_invoice_issuer_id',
        'electronic_invoice_total_xml',
        'electronic_invoice_validated_at',
        'electronic_invoice_validation_notes',
        'net_amount',
        'payment_method',
        'reference_number',
        'status',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'period_start_date' => 'date',
            'period_end_date' => 'date',
            'payment_date' => 'date',
            'gross_amount' => 'decimal:2',
            'technical_hours' => 'decimal:2',
            'validated_technical_hours' => 'decimal:2',
            'projected_technical_hours' => 'decimal:2',
            'technical_hourly_rate' => 'decimal:2',
            'soft_skills_sessions' => 'integer',
            'projected_soft_skills_sessions' => 'integer',
            'soft_skills_flat_rate' => 'decimal:2',
            'ccss_deduction' => 'decimal:2',
            'banco_popular_deduction' => 'decimal:2',
            'income_tax_deduction' => 'decimal:2',
            'aguinaldo_provision' => 'decimal:2',
            'vacation_provision' => 'decimal:2',
            'iva_amount' => 'decimal:2',
            'electronic_invoice_total_xml' => 'decimal:2',
            'electronic_invoice_validated_at' => 'datetime',
            'net_amount' => 'decimal:2',
        ];
    }

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(StaffContract::class, 'staff_contract_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function electronicInvoiceAttachment(): BelongsTo
    {
        return $this->belongsTo(RecordAttachment::class, 'electronic_invoice_attachment_id');
    }

    public function electronicInvoiceXmlAttachment(): BelongsTo
    {
        return $this->belongsTo(RecordAttachment::class, 'electronic_invoice_xml_attachment_id');
    }

    public function attendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StaffAttendance::class, 'staff_payment_id');
    }

    /**
     * Evalúa el estado de conciliación real vs. proyectado de un pago de Servicios Profesionales.
     *
     * @return array{status: string, billed_hours: float, reconciled_hours: float, missing_hours: float, projected_hours: float}
     */
    public function reconciliationStatus(): array
    {
        $projected = round((float) $this->projected_technical_hours, 2);
        $billed = round((float) $this->technical_hours, 2);

        if ($this->hiring_regime !== 'servicios_profesionales' || $projected <= 0 || $billed <= 0) {
            return [
                'status' => 'no_projection',
                'billed_hours' => $billed,
                'reconciled_hours' => $billed,
                'missing_hours' => 0.0,
                'projected_hours' => 0.0,
            ];
        }

        $linked = $this->relationLoaded('attendances')
            ? $this->attendances
            : $this->attendances()->get();

        $reconciled = round(
            (float) $linked
                ->where('class_type', StaffAttendance::TYPE_TECHNICAL)
                ->where('validation_status', 'validada')
                ->sum('hours_worked'),
            2
        );

        $missing = round(max(0.0, $billed - $reconciled), 2);
        if ($missing <= 0.01) {
            $status = 'conciliado';
        } elseif ($this->period_end_date && now()->toDateString() > $this->period_end_date->toDateString()) {
            $status = 'faltante';
        } else {
            $status = 'en_curso';
        }

        return [
            'status' => $status,
            'billed_hours' => $billed,
            'reconciled_hours' => $reconciled,
            'missing_hours' => $missing,
            'projected_hours' => $projected,
        ];
    }

    public static function nextVoucherNumber(): string
    {
        $year = now()->format('Y');
        $count = static::query()->whereYear('created_at', $year)->count() + 1;

        return sprintf('COM-%s-%05d', $year, $count);
    }
}
