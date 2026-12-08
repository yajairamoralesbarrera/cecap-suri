<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopParticipant extends Model
{
    use PreventsPhysicalDeletion;

    public const STATUS_REGISTERED = 'inscrita';

    public const STATUS_ATTENDED = 'asistio';

    public const STATUS_ABSENT = 'ausente';

    protected $fillable = [
        'workshop_id',
        'student_id',
        'participant_name',
        'identification_number',
        'email',
        'phone',
        'attended',
        'attendance_status',
        'attendance_marked_at',
        'attendance_marked_by',
        'certificate_code',
        'certificate_issued_at',
        'certificate_issued_by',
        'amount_charged',
        'payment_method',
        'payment_status',
        'payment_reference',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'attended' => 'boolean',
            'attendance_marked_at' => 'datetime',
            'certificate_issued_at' => 'datetime',
            'amount_charged' => 'decimal:2',
        ];
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attendanceMarker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendance_marked_by');
    }

    public function certificateIssuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'certificate_issued_by');
    }

    public function isAttended(): bool
    {
        return (bool) $this->attended && $this->attendance_status === self::STATUS_ATTENDED;
    }

    public function attendanceStatusLabel(): string
    {
        return match ($this->attendance_status) {
            self::STATUS_ATTENDED => 'Asistió',
            self::STATUS_ABSENT => 'Ausente',
            default => 'Inscrita (pendiente)',
        };
    }

    public function ensureCertificateCode(int $issuerId): string
    {
        if (! $this->isAttended()) {
            throw new \DomainException('Solo se puede emitir certificado a participantes con asistencia confirmada (Asistió).');
        }

        if ($this->certificate_code) {
            return $this->certificate_code;
        }

        $code = static::nextCertificateCode();
        $this->update([
            'certificate_code' => $code,
            'certificate_issued_at' => now(),
            'certificate_issued_by' => $issuerId,
        ]);

        \App\Services\AuditService::log(
            event: 'activities.certificate_issued',
            module: 'actividades',
            auditable: $this,
            newValues: [
                'workshop_id' => $this->workshop_id,
                'participant_name' => $this->participant_name,
                'certificate_code' => $code,
            ],
            reason: 'Emisión de certificado de participación a asistente confirmada'
        );

        return $code;
    }

    public static function nextCertificateCode(): string
    {
        $year = now()->format('Y');
        $prefix = sprintf('CERT-TAL-%s-', $year);
        $last = static::query()
            ->where('certificate_code', 'like', $prefix.'%')
            ->orderByDesc('certificate_code')
            ->value('certificate_code');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return sprintf('%s%04d', $prefix, $seq);
    }
}
