<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProficiencyExamSession extends Model
{
    use PreventsPhysicalDeletion;

    public const TYPE_ENGLISH = 'ingles';

    public const TYPE_COMPUTING = 'computacion';

    protected $fillable = [
        'subject_type',
        'exam_date',
        'start_time',
        'end_time',
        'teacher_id',
        'teacher_name',
        'location',
        'fee_amount',
        'max_capacity',
        'notes',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
            'fee_amount' => 'decimal:2',
            'max_capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function subjectLabel(): string
    {
        return $this->subject_type === self::TYPE_COMPUTING ? 'Computación' : 'Inglés';
    }

    public function effectiveFee(?InstitutionSetting $settings = null): float
    {
        if ($this->fee_amount !== null) {
            return round((float) $this->fee_amount, 2);
        }

        $settings = $settings ?? InstitutionSetting::current();

        return $this->subject_type === self::TYPE_COMPUTING
            ? $settings->computingProficiencyExamFee()
            : $settings->englishProficiencyExamFee();
    }

    public function effectiveTeacherName(): string
    {
        return $this->teacher?->name ?: ($this->teacher_name ?: 'Por confirmar con docente');
    }

    public function getFormattedSlotAttribute(): string
    {
        return sprintf(
            '%s · %s–%s · %s%s',
            $this->exam_date?->format('d/m/Y') ?? '',
            $this->start_time,
            $this->end_time,
            $this->effectiveTeacherName(),
            $this->location ? ' ('.$this->location.')' : ''
        );
    }
}
