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
        'staff_email_domain',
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
        'soft_skills_min_attendance_percent',
        'scholarship_direction_approval_threshold',
        'socioeconomic_scholarship_brackets',
        'english_proficiency_exam_fee',
        'computing_proficiency_exam_fee',
        'late_fee_percent',
        'prof_technical_hourly_rate',
        'prof_soft_skills_flat_rate',
        'monthly_due_day',
        'graduation_current_tomo',
        'graduation_current_folio',
        'graduation_next_asiento',
        'graduation_act_prefix',
        'graduation_next_act_number',
        'enabled_modules',
        'mfa_enabled',
        'mfa_required_roles',
        'receipt_prefix',
        'diploma_footer_text',
        'director_name',
        'director_title',
        'director_user_id',
        'academic_coordinator_user_id',
        'academic_coordinator_name',
        'academic_coordinator_title',
        'administrative_assistant_user_id',
        'administrative_assistant_name',
        'administrative_assistant_title',
        'soft_skills_teacher_user_id',
        'soft_skills_teacher_name',
        'soft_skills_teacher_title',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'online_enrollment_provisional_days' => 'integer',
            'require_financial_solvency_for_graduation' => 'boolean',
            'soft_skills_min_attendance_percent' => 'decimal:2',
            'scholarship_direction_approval_threshold' => 'decimal:2',
            'socioeconomic_scholarship_brackets' => 'array',
            'english_proficiency_exam_fee' => 'decimal:2',
            'computing_proficiency_exam_fee' => 'decimal:2',
            'late_fee_percent' => 'decimal:2',
            'prof_technical_hourly_rate' => 'decimal:2',
            'prof_soft_skills_flat_rate' => 'decimal:2',
            'monthly_due_day' => 'integer',
            'graduation_next_asiento' => 'integer',
            'graduation_next_act_number' => 'integer',
            'enabled_modules' => 'array',
            'mfa_enabled' => 'boolean',
            'mfa_required_roles' => 'array',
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
                'staff_email_domain' => 'proyectosuri.org',
                'theme_color' => '#107050',
                'accent_color' => '#68A040',
                'logo_path' => '/images/logo-suri.png',
                'online_enrollment_provisional_days' => 7,
                'online_enrollment_notice' => 'Su solicitud en línea queda en estado provisional por 7 días naturales. Debe presentarse en CeCap para cancelar la matrícula y la primera mensualidad y así confirmar su cupo.',
                'attention_hours' => 'Lunes a Viernes de 8:00 a.m. a 4:30 p.m. · Sábados de 8:00 a.m. a 12:00 m.d.',
                'gender_policy_message' => 'Actualmente nuestros programas de formación técnica y capacitación están dirigidos exclusivamente a mujeres, por lo que esta solicitud no cumple con los parámetros de ingreso de la institución.',
                'require_financial_solvency_for_graduation' => true,
                'soft_skills_min_attendance_percent' => 80.00,
                'scholarship_direction_approval_threshold' => 80.00,
                'late_fee_percent' => 10.00,
                'monthly_due_day' => 15,
                'graduation_current_tomo' => 'I',
                'graduation_current_folio' => '01',
                'graduation_next_asiento' => 1,
                'graduation_act_prefix' => 'ACTA',
                'graduation_next_act_number' => 1,
                'director_name' => 'Dirección General CeCap',
                'director_title' => 'Directora General',
                'academic_coordinator_title' => 'Coordinadora Académica',
                'administrative_assistant_title' => 'Asistente Administrativo',
                'soft_skills_teacher_title' => 'Profesora de Habilidades Blandas',
                'enabled_modules' => json_encode(array_fill_keys(array_keys(config('cecap.modules', [])), true)),
                'receipt_prefix' => 'REC',
            ];
        });

        $instance = new static;
        $instance->setRawAttributes($attributes, true);
        $instance->exists = isset($attributes['id']);

        return $instance;
    }

    public function staffEmailDomain(): string
    {
        $clean = strtolower(ltrim(trim((string) ($this->staff_email_domain ?: 'proyectosuri.org')), '@'));

        return $clean !== '' ? $clean : 'proyectosuri.org';
    }

    public function softSkillsMinAttendancePercent(): float
    {
        $value = $this->soft_skills_min_attendance_percent;

        return is_numeric($value) ? round(max(0.0, min(100.0, (float) $value)), 2) : 80.00;
    }

    /**
     * Resuelve el firmante de Dirección:
     * 1) Usuario asignado explícitamente (director_user_id)
     * 2) Nombre manual parametrizado (si difiere del genérico por defecto)
     * 3) Usuario activo con rol 'direccion'
     * 4) Fallback al campo director_name / 'Dirección General'
     *
     * @return array{name: string, title: string, source: string}
     */
    public function resolveDirectorSignatory(): array
    {
        $title = trim((string) ($this->director_title ?: 'Directora General')) ?: 'Directora General';

        if (! empty($this->director_user_id)) {
            $user = User::query()->where('id', $this->director_user_id)->where('is_active', true)->first();
            if ($user) {
                return ['name' => $user->name, 'title' => $title, 'source' => 'usuario'];
            }
        }

        $manual = trim((string) ($this->director_name ?? ''));
        $genericDefaults = ['', 'Dirección General', 'Dirección General CeCap', 'Dirección'];
        if ($manual !== '' && ! in_array($manual, $genericDefaults, true)) {
            return ['name' => $manual, 'title' => $title, 'source' => 'manual'];
        }

        $roleUser = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'direccion'))
            ->orderBy('id')
            ->first();

        if ($roleUser) {
            return ['name' => $roleUser->name, 'title' => $title, 'source' => 'rol_direccion'];
        }

        return [
            'name' => $manual !== '' ? $manual : 'Dirección General CeCap',
            'title' => $title,
            'source' => 'defecto',
        ];
    }

    /**
     * Resuelve siempre la Coordinadora Académica institucional (sin sustituirla por Coordinadora de Área/Curso).
     *
     * @return array{name: string, title: string, source: string}
     */
    public function resolveAcademicCoordinatorSignatory(): array
    {
        $defaultTitle = trim((string) ($this->academic_coordinator_title ?: 'Coordinadora Académica')) ?: 'Coordinadora Académica';

        if (! empty($this->academic_coordinator_user_id)) {
            $coordUser = User::query()->where('id', $this->academic_coordinator_user_id)->where('is_active', true)->first();
            if ($coordUser) {
                return ['name' => $coordUser->name, 'title' => $defaultTitle, 'source' => 'institucional_usuario'];
            }
        }

        if (filled($this->academic_coordinator_name)) {
            return ['name' => trim((string) $this->academic_coordinator_name), 'title' => $defaultTitle, 'source' => 'institucional_manual'];
        }

        $roleCoord = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'coordinacion_academica'))
            ->orderBy('id')
            ->first();

        if ($roleCoord) {
            return ['name' => $roleCoord->name, 'title' => $defaultTitle, 'source' => 'rol_coordinacion'];
        }

        return ['name' => 'Coordinación Académica', 'title' => $defaultTitle, 'source' => 'defecto'];
    }

    /**
     * Resuelve el firmante Asistente Administrativo:
     * 1) Usuario asignado explícitamente (administrative_assistant_user_id)
     * 2) Nombre manual parametrizado (administrative_assistant_name)
     * 3) Primer usuario activo con rol 'secretaria' o 'administracion_caja'
     * 4) Fallback a 'Asistente Administrativo'
     *
     * @return array{name: string, title: string, source: string}
     */
    public function resolveAdministrativeAssistantSignatory(): array
    {
        $title = trim((string) ($this->administrative_assistant_title ?: 'Asistente Administrativo')) ?: 'Asistente Administrativo';

        if (! empty($this->administrative_assistant_user_id)) {
            $user = User::query()->where('id', $this->administrative_assistant_user_id)->where('is_active', true)->first();
            if ($user) {
                return ['name' => $user->name, 'title' => $title, 'source' => 'usuario'];
            }
        }

        if (filled($this->administrative_assistant_name)) {
            return ['name' => trim((string) $this->administrative_assistant_name), 'title' => $title, 'source' => 'manual'];
        }

        $roleUser = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['secretaria', 'administracion_caja']))
            ->orderBy('id')
            ->first();

        if ($roleUser) {
            return ['name' => $roleUser->name, 'title' => $title, 'source' => 'rol_asistente'];
        }

        return ['name' => 'Asistente Administrativo', 'title' => $title, 'source' => 'defecto'];
    }

    /**
     * Resuelve el firmante único de la Carta Mensual de Asistencia IMAS:
     * 'directora' | 'coordinadora_academica' | 'asistente_administrativo'
     *
     * @return array{role: string, name: string, title: string, source: string}
     */
    public function resolveImasLetterSignatory(string $signerRole = 'directora'): array
    {
        $cleanRole = in_array($signerRole, ['directora', 'coordinadora_academica', 'asistente_administrativo'], true)
            ? $signerRole
            : 'directora';

        $resolved = match ($cleanRole) {
            'coordinadora_academica' => $this->resolveAcademicCoordinatorSignatory(),
            'asistente_administrativo' => $this->resolveAdministrativeAssistantSignatory(),
            default => $this->resolveDirectorSignatory(),
        };

        return array_merge(['role' => $cleanRole], $resolved);
    }

    /**
     * Devuelve las 3 opciones de firmante disponibles para la Carta Mensual IMAS con su nombre actual resuelto.
     *
     * @return array<string, array{role: string, label: string, name: string, title: string}>
     */
    public function imasSignatoryOptions(): array
    {
        $director = $this->resolveDirectorSignatory();
        $coord = $this->resolveAcademicCoordinatorSignatory();
        $asistente = $this->resolveAdministrativeAssistantSignatory();

        return [
            'directora' => [
                'role' => 'directora',
                'label' => 'Directora — '.$director['name'],
                'name' => $director['name'],
                'title' => $director['title'],
            ],
            'coordinadora_academica' => [
                'role' => 'coordinadora_academica',
                'label' => 'Coordinadora Académica — '.$coord['name'],
                'name' => $coord['name'],
                'title' => $coord['title'],
            ],
            'asistente_administrativo' => [
                'role' => 'asistente_administrativo',
                'label' => 'Asistente Administrativo — '.$asistente['name'],
                'name' => $asistente['name'],
                'title' => $asistente['title'],
            ],
        ];
    }

    /**
     * Resuelve la Profesora de Habilidades Blandas firmante de la Carta de Habilidades Blandas.
     *
     * @return array{name: string, title: string, source: string}
     */
    public function resolveSoftSkillsTeacherSignatory(?Student $student = null): array
    {
        $title = trim((string) ($this->soft_skills_teacher_title ?: 'Profesora de Habilidades Blandas')) ?: 'Profesora de Habilidades Blandas';

        if (! empty($this->soft_skills_teacher_user_id)) {
            $user = User::query()->where('id', $this->soft_skills_teacher_user_id)->where('is_active', true)->first();
            if ($user) {
                return ['name' => $user->name, 'title' => $title, 'source' => 'usuario'];
            }
        }

        if (filled($this->soft_skills_teacher_name)) {
            return ['name' => trim((string) $this->soft_skills_teacher_name), 'title' => $title, 'source' => 'manual'];
        }

        if ($student) {
            $recorder = SoftSkillAttendance::with('recorder.roles')
                ->where('student_id', $student->id)
                ->latest('id')
                ->get()
                ->pluck('recorder')
                ->filter(fn ($u) => $u && $u->is_active && $u->hasRole('profesora'))
                ->first();

            if ($recorder) {
                return ['name' => $recorder->name, 'title' => $title, 'source' => 'asistencia_profesora'];
            }
        }

        $roleTeacher = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'profesora'))
            ->orderBy('id')
            ->first();

        if ($roleTeacher) {
            return ['name' => $roleTeacher->name, 'title' => $title, 'source' => 'rol_profesora'];
        }

        return ['name' => 'Profesora de Habilidades Blandas', 'title' => $title, 'source' => 'defecto'];
    }

    /**
     * Resuelve la Coordinadora firmante de Actas/Diplomas (por curso, por categoría, institucional o por rol 'coordinacion_academica').
     *
     * @return array{name: string, title: string, source: string}
     */
    public function resolveCoordinatorSignatory(?Course $course = null): array
    {
        if ($course) {
            $courseTitle = trim((string) ($course->coordinator_title ?: 'Coordinadora del Curso')) ?: 'Coordinadora del Curso';

            if (! empty($course->coordinator_user_id)) {
                $courseUser = User::query()->where('id', $course->coordinator_user_id)->where('is_active', true)->first();
                if ($courseUser) {
                    return ['name' => $courseUser->name, 'title' => $courseTitle, 'source' => 'curso_usuario'];
                }
            }

            if (filled($course->coordinator_name)) {
                return ['name' => trim((string) $course->coordinator_name), 'title' => $courseTitle, 'source' => 'curso_manual'];
            }

            $course->loadMissing('category');
            if ($course->category) {
                $catCoord = $course->category->coordinators()->where('users.is_active', true)->orderBy('users.id')->first();
                if ($catCoord) {
                    return ['name' => $catCoord->name, 'title' => 'Coordinadora de Área', 'source' => 'categoria_rol'];
                }
            }
        }

        return $this->resolveAcademicCoordinatorSignatory();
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

    public function profTechnicalHourlyRate(): float
    {
        $value = $this->prof_technical_hourly_rate;

        return is_numeric($value) ? round(max(0.0, (float) $value), 2) : 10000.00;
    }

    public function profSoftSkillsFlatRate(): float
    {
        $value = $this->prof_soft_skills_flat_rate;

        return is_numeric($value) ? round(max(0.0, (float) $value), 2) : 15000.00;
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

    public const DEFAULT_MFA_REQUIRED_ROLES = [
        'direccion',
        'secretaria',
        'administracion_caja',
        'coordinacion_academica',
        'coordinador_categoria',
        'profesora',
    ];

    public function isModuleEnabled(string $module): bool
    {
        $modules = $this->enabled_modules ?? [];

        return (bool) ($modules[$module] ?? true);
    }

    public function isMfaEnabled(): bool
    {
        return $this->mfa_enabled === null ? true : (bool) $this->mfa_enabled;
    }

    /**
     * Roles con MFA obligatorio por defecto: todos los roles internos EXCEPTO super_admin y alumna.
     *
     * @return list<string>
     */
    public function mfaRequiredRoles(): array
    {
        if (is_array($this->mfa_required_roles)) {
            return array_values(array_unique(array_filter($this->mfa_required_roles, 'is_string')));
        }

        return self::DEFAULT_MFA_REQUIRED_ROLES;
    }

    /**
     * @return list<array{label: string, min_net_income: float, max_net_income: ?float, scholarship_percent: float}>
     */
    public static function defaultSocioeconomicScholarshipBrackets(): array
    {
        return [
            ['label' => 'Vulnerabilidad Alta', 'min_net_income' => 0.0, 'max_net_income' => 100000.0, 'scholarship_percent' => 75.0],
            ['label' => 'Vulnerabilidad Media', 'min_net_income' => 100000.01, 'max_net_income' => 200000.0, 'scholarship_percent' => 50.0],
            ['label' => 'Apoyo Parcial', 'min_net_income' => 200000.01, 'max_net_income' => 300000.0, 'scholarship_percent' => 25.0],
            ['label' => 'Sin Beca Socioeconómica', 'min_net_income' => 300000.01, 'max_net_income' => null, 'scholarship_percent' => 0.0],
        ];
    }

    /**
     * @return list<array{label: string, min_net_income: float, max_net_income: ?float, scholarship_percent: float}>
     */
    public function socioeconomicScholarshipBrackets(): array
    {
        $raw = $this->socioeconomic_scholarship_brackets;
        if (! is_array($raw) || empty($raw)) {
            return self::defaultSocioeconomicScholarshipBrackets();
        }

        $normalized = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized[] = [
                'label' => trim((string) ($row['label'] ?? 'Tramo')),
                'min_net_income' => round(max(0.0, (float) ($row['min_net_income'] ?? 0)), 2),
                'max_net_income' => (isset($row['max_net_income']) && $row['max_net_income'] !== '' && $row['max_net_income'] !== null)
                    ? round(max(0.0, (float) $row['max_net_income']), 2)
                    : null,
                'scholarship_percent' => round(max(0.0, min(100.0, (float) ($row['scholarship_percent'] ?? 0))), 2),
            ];
        }

        usort($normalized, fn (array $a, array $b) => $a['min_net_income'] <=> $b['min_net_income']);

        return $normalized ?: self::defaultSocioeconomicScholarshipBrackets();
    }

    public function englishProficiencyExamFee(): float
    {
        $val = $this->english_proficiency_exam_fee;

        return is_numeric($val) ? round(max(0.0, (float) $val), 2) : 15000.00;
    }

    public function computingProficiencyExamFee(): float
    {
        $val = $this->computing_proficiency_exam_fee;

        return is_numeric($val) ? round(max(0.0, (float) $val), 2) : 15000.00;
    }
}
