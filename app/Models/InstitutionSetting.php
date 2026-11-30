<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class InstitutionSetting extends Model
{
    use PreventsPhysicalDeletion;

    protected $fillable = [
        'institution_name',
        'short_name',
        'legal_id',
        'country',
        'phone',
        'email',
        'address',
        'website',
        'theme_color',
        'accent_color',
        'logo_path',
        'online_enrollment_provisional_days',
        'online_enrollment_notice',
        'attention_hours',
        'gender_policy_message',
        'require_financial_solvency_for_graduation',
        'scholarship_direction_approval_threshold',
        'late_fee_percent',
        'monthly_due_day',
        'graduation_current_tomo',
        'graduation_current_folio',
        'graduation_next_asiento',
        'graduation_act_prefix',
        'graduation_next_act_number',
        'enabled_modules',
        'receipt_prefix',
        'diploma_footer_text',
        'director_name',
        'director_title',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'online_enrollment_provisional_days' => 'integer',
            'require_financial_solvency_for_graduation' => 'boolean',
            'scholarship_direction_approval_threshold' => 'decimal:2',
            'late_fee_percent' => 'decimal:2',
            'monthly_due_day' => 'integer',
            'graduation_next_asiento' => 'integer',
            'graduation_next_act_number' => 'integer',
            'enabled_modules' => 'array',
        ];
    }

    public static function current(): self
    {
        $attributes = Cache::remember('cecap.institution_settings_v2', 300, function (): array {
            $record = static::query()->first();

            if ($record) {
                return $record->getAttributes();
            }

            return [
                'institution_name' => 'CeCap — SURÍ Proyecto Educativo',
                'short_name' => 'CeCap SURÍ',
                'legal_id' => '3-002-000000',
                'country' => 'Costa Rica',
                'phone' => '+506 2200-0000',
                'email' => 'info@cecap.or.cr',
                'theme_color' => '#107050',
                'accent_color' => '#68A040',
                'logo_path' => '/images/logo-suri.png',
                'online_enrollment_provisional_days' => 7,
                'online_enrollment_notice' => 'Su solicitud en línea queda en estado provisional por 7 días naturales. Debe presentarse en CeCap para cancelar la matrícula y la primera mensualidad y así confirmar su cupo.',
                'attention_hours' => 'Lunes a Viernes de 8:00 a.m. a 4:30 p.m. · Sábados de 8:00 a.m. a 12:00 m.d.',
                'gender_policy_message' => 'Actualmente nuestros programas de formación técnica y capacitación están dirigidos exclusivamente a mujeres, por lo que esta solicitud no cumple con los parámetros de ingreso de la institución.',
                'require_financial_solvency_for_graduation' => true,
                'scholarship_direction_approval_threshold' => 80.00,
                'late_fee_percent' => 10.00,
                'monthly_due_day' => 15,
                'graduation_current_tomo' => 'I',
                'graduation_current_folio' => '01',
                'graduation_next_asiento' => 1,
                'graduation_act_prefix' => 'ACTA',
                'graduation_next_act_number' => 1,
                'enabled_modules' => json_encode(array_fill_keys(array_keys(config('cecap.modules', [])), true)),
                'receipt_prefix' => 'REC',
            ];
        });

        $instance = new static;
        $instance->setRawAttributes($attributes, true);
        $instance->exists = isset($attributes['id']);

        return $instance;
    }

    public function scholarshipApprovalThreshold(): float
    {
        $value = $this->scholarship_direction_approval_threshold;

        return is_numeric($value) ? round((float) $value, 2) : 80.00;
    }

    public function lateFeePercent(): float
    {
        $value = $this->late_fee_percent;

        return is_numeric($value) ? round(max(0.0, (float) $value), 2) : 10.00;
    }

    public function monthlyDueDay(): int
    {
        $value = (int) ($this->monthly_due_day ?? 15);

        return max(1, min(28, $value ?: 15));
    }

    /**
     * @return array{tomo: string, folio: string, asiento: string, next_asiento_int: int, act_prefix: string, next_act_int: int, act_number: string}
     */
    public function graduationBookConsecutives(): array
    {
        $tomo = trim((string) ($this->graduation_current_tomo ?: 'I')) ?: 'I';
        $folio = trim((string) ($this->graduation_current_folio ?: '01')) ?: '01';
        $nextAsiento = max(1, (int) ($this->graduation_next_asiento ?: 1));
        $prefix = strtoupper(trim((string) ($this->graduation_act_prefix ?: 'ACTA'))) ?: 'ACTA';
        $nextAct = max(1, (int) ($this->graduation_next_act_number ?: 1));

        return [
            'tomo' => $tomo,
            'folio' => $folio,
            'asiento' => str_pad((string) $nextAsiento, 3, '0', STR_PAD_LEFT),
            'next_asiento_int' => $nextAsiento,
            'act_prefix' => $prefix,
            'next_act_int' => $nextAct,
            'act_number' => sprintf('%s-%s-%04d', $prefix, now()->format('Y'), $nextAct),
        ];
    }

    public static function clearCache(): void
    {
        Cache::forget('cecap.institution_settings');
        Cache::forget('cecap.institution_settings_v2');
    }

    public function logoUrl(): string
    {
        return $this->logo_path ?: '/images/logo-suri.png';
    }

    public function logoDataUri(): ?string
    {
        $relative = ltrim($this->logoUrl(), '/');
        $path = public_path($relative);
        if (! is_file($path)) {
            $path = public_path('images/logo-suri.png');
        }
        if (! is_file($path)) {
            return null;
        }
        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
    }

    public function isModuleEnabled(string $module): bool
    {
        $modules = $this->enabled_modules ?? [];

        return (bool) ($modules[$module] ?? true);
    }
}
