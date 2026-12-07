<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    use PreventsPhysicalDeletion;

    public const TYPE_TECHNICAL = 'clase_tecnica';

    public const TYPE_SOFT_SKILLS = 'habilidades_blandas';

    protected $fillable = [
        'staff_member_id',
        'course_edition_id',
        'class_type',
        'attendance_date',
        'start_time',
        'end_time',
        'hours_worked',
        'topic',
        'notes',
        'recorded_by',
        'validation_status',
        'validated_by',
        'validated_at',
        'validation_notes',
        'staff_payment_id',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'hours_worked' => 'decimal:2',
            'validated_at' => 'datetime',
        ];
    }

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class);
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(CourseEdition::class, 'course_edition_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(StaffPayment::class, 'staff_payment_id');
    }

    public function getClassTypeLabelAttribute(): string
    {
        return $this->class_type === self::TYPE_SOFT_SKILLS
            ? 'Habilidades Blandas (Tarifa única)'
            : 'Clase Técnica (Por hora)';
    }

    public function getValidationStatusLabelAttribute(): string
    {
        return match ($this->validation_status) {
            'validada' => 'Validada',
            'rechazada' => 'Rechazada',
            'anulada' => 'Anulada',
            default => 'Pendiente de validación',
        };
    }
}
