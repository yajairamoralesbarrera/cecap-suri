<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GraduationRecord extends Model
{
    use PreventsPhysicalDeletion;

    protected $fillable = [
        'enrollment_id',
        'student_id',
        'diploma_template_id',
        'final_grade',
        'attendance_percent',
        'is_academic_excellence',
        'is_financially_solvent',
        'solvency_exception_authorized',
        'solvency_exception_reason',
        'solvency_exception_by',
        'tomo',
        'folio',
        'asiento',
        'act_number',
        'graduation_date',
        'verification_token',
        'status',
        'issued_by',
        'approved_by',
        'approved_at',
        'finalized_by',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'final_grade' => 'decimal:2',
            'attendance_percent' => 'decimal:2',
            'is_academic_excellence' => 'boolean',
            'is_financially_solvent' => 'boolean',
            'solvency_exception_authorized' => 'boolean',
            'graduation_date' => 'date',
            'approved_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $record): void {
            if (empty($record->verification_token)) {
                $record->verification_token = (string) Str::uuid();
            }
        });
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DiplomaTemplate::class, 'diploma_template_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function solvencyExceptionAuthorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solvency_exception_by');
    }

    public static function nextActNumber(): string
    {
        $cfg = InstitutionSetting::current()->graduationBookConsecutives();
        $prefix = $cfg['act_prefix'];
        $year = now()->format('Y');
        $distinctActs = static::query()
            ->where('status', 'emitido')
            ->whereNotNull('act_number')
            ->whereYear('created_at', $year)
            ->distinct()
            ->count('act_number');
        $seq = max($cfg['next_act_int'], $distinctActs + 1);

        $candidate = sprintf('%s-%s-%04d', $prefix, $year, $seq);
        while (static::query()->where('status', 'emitido')->where('act_number', $candidate)->exists()) {
            $seq++;
            $candidate = sprintf('%s-%s-%04d', $prefix, $year, $seq);
        }

        return $candidate;
    }
}
