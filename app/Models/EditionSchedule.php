<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EditionSchedule extends Model
{
    use PreventsPhysicalDeletion;

    protected $fillable = [
        'course_edition_id',
        'edition_subject_assignment_id',
        'shift_id',
        'modality_id',
        'classroom_id',
        'teacher_id',
        'day_of_week',
        'start_minute',
        'end_minute',
        'start_date',
        'end_date',
        'is_active',
        'is_makeup',
        'replaces_date',
        'makeup_reason',
        'approval_status',
        'approved_by',
        'approved_at',
        'approval_notes',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $schedule): void {
            if ($schedule->course_edition_id && ($schedule->shift_id === null || $schedule->modality_id === null || $schedule->isDirty('course_edition_id'))) {
                $edition = $schedule->relationLoaded('edition') && (int) $schedule->edition?->id === (int) $schedule->course_edition_id
                    ? $schedule->edition
                    : CourseEdition::query()->select(['id', 'shift_id', 'modality_id'])->find($schedule->course_edition_id);

                if ($edition) {
                    $schedule->shift_id = $edition->shift_id;
                    $schedule->modality_id = $edition->modality_id;
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'replaces_date' => 'date',
            'approved_at' => 'datetime',
            'is_active' => 'boolean',
            'is_makeup' => 'boolean',
        ];
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(CourseEdition::class, 'course_edition_id');
    }

    public function subjectAssignment(): BelongsTo
    {
        return $this->belongsTo(EditionSubjectAssignment::class, 'edition_subject_assignment_id');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(AcademicShift::class, 'shift_id');
    }

    public function modality(): BelongsTo
    {
        return $this->belongsTo(AcademicModality::class, 'modality_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function timeToMinutes(string $hhmm): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $hhmm));

        return ($hours * 60) + $minutes;
    }

    public static function minutesToTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public function getDurationHoursAttribute(): float
    {
        return round(max(0, ((int) $this->end_minute - (int) $this->start_minute)) / 60, 2);
    }

    public function getFormattedSlotAttribute(): string
    {
        $day = config('cecap.days_of_week.'.$this->day_of_week, 'Día '.$this->day_of_week);
        $timeRange = sprintf('%s - %s', self::minutesToTime($this->start_minute), self::minutesToTime($this->end_minute));

        if ($this->is_makeup && $this->start_date) {
            return sprintf('Reposición %s %s · %s', $day, $this->start_date->format('d/m/Y'), $timeRange);
        }

        if ($this->edition_subject_assignment_id && $this->relationLoaded('subjectAssignment') && $this->subjectAssignment) {
            return sprintf(
                '%s %s · %s (%s–%s)',
                $day,
                $timeRange,
                $this->subjectAssignment->display_label,
                $this->start_date?->format('d/m') ?? '',
                $this->end_date?->format('d/m/Y') ?? ''
            );
        }

        return sprintf('%s %s', $day, $timeRange);
    }
}
