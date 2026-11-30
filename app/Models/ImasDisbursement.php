<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImasDisbursement extends Model
{
    use PreventsPhysicalDeletion;

    /** @var array<string, string> */
    public const CATEGORIES = [
        'matricula' => 'Matrícula',
        'mensualidad' => 'Mensualidades',
        'seminarios' => 'Seminarios',
        'talleres' => 'Talleres',
        'equipos' => 'Equipos',
        'materiales' => 'Materiales',
        'seguro_accidentes' => 'Seguro de Accidentes',
        'graduacion' => 'Graduación',
        'otros' => 'Otros',
    ];

    /** @var array<string, string> */
    public const SHORT_LABELS = [
        'matricula' => 'Matrícula',
        'mensualidad' => 'Mensualidad',
        'seminarios' => 'Seminarios',
        'talleres' => 'Talleres',
        'equipos' => 'Equipos',
        'materiales' => 'Materiales',
        'seguro_accidentes' => 'Seg. Accid.',
        'graduacion' => 'Graduación',
        'otros' => 'Otros',
    ];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        'abonado' => 'Abonado en cuenta SURÍ',
        'pendiente' => 'Aprobado / Pendiente de abono',
        'parcial' => 'Abono parcial',
        'anulado' => 'Anulado',
    ];

    protected $fillable = [
        'student_id',
        'enrollment_id',
        'payer_id',
        'period_year',
        'period_month',
        'category',
        'concept',
        'approved_amount',
        'deposited_amount',
        'deposit_date',
        'bank_reference',
        'imas_file_number',
        'status',
        'void_reason',
        'voided_at',
        'voided_by',
        'linked_receipt_id',
        'notes',
        'recorded_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'approved_amount' => 'decimal:2',
            'deposited_amount' => 'decimal:2',
            'deposit_date' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(Payer::class);
    }

    public function linkedReceipt(): BelongsTo
    {
        return $this->belongsTo(PaymentReceipt::class, 'linked_receipt_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', (string) $this->category));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getPendingDifferenceAttribute(): float
    {
        if ($this->status === 'anulado') {
            return 0.0;
        }

        return round(max(0.0, (float) $this->approved_amount - (float) $this->deposited_amount), 2);
    }
}
