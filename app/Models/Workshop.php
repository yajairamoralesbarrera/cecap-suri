<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workshop extends Model
{
    use PreventsPhysicalDeletion;

    protected $fillable = [
        'code',
        'title',
        'workshop_type',
        'description',
        'facilitator_name',
        'event_date',
        'start_time',
        'end_time',
        'location',
        'max_capacity',
        'soft_skills_absence_credits',
        'cost',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'soft_skills_absence_credits' => 'integer',
            'cost' => 'decimal:2',
        ];
    }

    public function participants(): HasMany
    {
        return $this->hasMany(WorkshopParticipant::class)->latest();
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(WorkshopParticipant::class)
            ->where('attended', true)
            ->where('attendance_status', WorkshopParticipant::STATUS_ATTENDED)
            ->orderBy('participant_name');
    }

    public function durationHours(): float
    {
        if (! $this->start_time || ! $this->end_time) {
            return 0.0;
        }

        try {
            $start = \Carbon\Carbon::createFromFormat('H:i', substr((string) $this->start_time, 0, 5));
            $end = \Carbon\Carbon::createFromFormat('H:i', substr((string) $this->end_time, 0, 5));
            $mins = $start->diffInMinutes($end, false);

            return $mins > 0 ? round($mins / 60, 2) : 0.0;
        } catch (\Throwable) {
            return 0.0;
        }
    }

    public static function nextCode(): string
    {
        $year = now()->format('Y');
        $count = static::query()->whereYear('created_at', $year)->count() + 1;

        return sprintf('TAL-%s-%04d', $year, $count);
    }
}
