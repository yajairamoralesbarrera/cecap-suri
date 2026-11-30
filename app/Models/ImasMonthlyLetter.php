<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImasMonthlyLetter extends Model
{
    use PreventsPhysicalDeletion;

    protected $fillable = [
        'letter_number',
        'student_id',
        'enrollment_id',
        'period_year',
        'period_month',
        'total_sessions',
        'present_count',
        'late_count',
        'excused_count',
        'absent_count',
        'attendance_percent',
        'soft_skills_attended',
        'soft_skills_total',
        'observations',
        'signer_role',
        'signer_name',
        'signer_title',
        'delivered_at',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'total_sessions' => 'integer',
            'present_count' => 'integer',
            'late_count' => 'integer',
            'excused_count' => 'integer',
            'absent_count' => 'integer',
            'attendance_percent' => 'decimal:2',
            'soft_skills_attended' => 'integer',
            'soft_skills_total' => 'integer',
            'delivered_at' => 'datetime',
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

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public static function nextLetterNumber(int $year, int $month): string
    {
        $prefix = sprintf('IMAS-%04d-%02d-', $year, $month);
        $count = static::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->count() + 1;

        while (static::query()->where('letter_number', sprintf('%s%04d', $prefix, $count))->exists()) {
            $count++;
        }

        return sprintf('%s%04d', $prefix, $count);
    }
}
