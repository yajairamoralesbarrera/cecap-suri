<?php

namespace App\Livewire;

use App\Models\AcademicCategory;
use App\Models\AuditLog;
use App\Models\CrProvince;
use App\Models\Enrollment;
use App\Models\FeeCharge;
use App\Models\GraduationRecord;
use App\Models\InstitutionSetting;
use App\Models\PaymentReceipt;
use App\Models\Picklist;
use App\Models\ProficiencyExamSession;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\User;
use App\Rules\ValidEmailDomain;
use App\Services\AuditService;
use App\Services\GovernanceService;
use App\Services\SocioeconomicAndExamService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

#[Layout('layouts.app')]
#[Title('Dirección y Gobernanza')]
class DirectionPage extends Component
{
    public string $tab = 'kpis';

    public ?string $feedback = null;

    public ?string $issuedTempPassword = null;

    // Tab 2: Crear Usuario Nuevo (siempre must_change_password = true)
    public ?int $new_user_staff_id = null;

    public string $new_user_name = '';

    public string $new_user_email = '';

    public string $new_user_recovery_email = '';

    public string $new_user_id_num = '';

    public string $new_user_phone = '';

    public string $new_user_password = 'CeCap1234*';

    public array $new_user_roles = ['secretaria'];

    public array $new_user_categories = [];

    // Edición de datos y accesos por persona
    public ?int $editingUserId = null;

    public string $edit_name = '';

    public string $edit_email = '';

    public string $edit_recovery_email = '';

    public string $edit_id_num = '';

    public string $edit_phone = '';

    public bool $edit_sync_collaborator = true;

    public ?int $edit_linked_staff_id = null;

    public string $edit_reason = '';

    public array $edit_roles = [];

    public bool $edit_uses_custom = false;

    public array $edit_direct_permissions = [];

    public array $edit_categories = [];

    // Creación rápida de categoría desde Gobernanza si el catálogo está vacío
    public string $quick_cat_code = '';

    public string $quick_cat_name = '';

    // Clonación segura de permisos (exige datos personales nuevos)
    public ?int $clone_source_user_id = null;

    public ?int $clone_staff_id = null;

    public string $clone_name = '';

    public string $clone_email = '';

    public string $clone_id_num = '';

    public string $clone_phone = '';

    public string $clone_temp_password = '';

    // Tab 3: Filtro Auditoría
    public string $audit_module_filter = '';

    // Tab 4: Picklists CR
    public string $pick_group = 'education_level';

    public string $pick_code = '';

    public string $pick_label = '';

    // Tab 5: Configuración Institucional y Módulos Globales
    public string $set_institution_name = '';

    public string $set_short_name = '';

    public string $set_phone = '';

    public string $set_email = '';

    public string $set_address = '';

    public int $set_provisional_days = 7;

    public string $set_online_notice = '';

    public string $set_attention_hours = '';

    public string $set_gender_policy_message = '';

    public bool $set_require_solvency = true;

    public float|string $set_soft_skills_min_attendance = 80;

    public float|string $set_scholarship_approval_threshold = 80;

    /** @var list<array{label: string, min_net_income: float|string, max_net_income: float|string|null, scholarship_percent: float|string}> */
    public array $set_socioeconomic_brackets = [];

    public float|string $set_english_exam_fee = 15000;

    public float|string $set_computing_exam_fee = 15000;

    // Calendario parametrizable de Exámenes de Suficiencia (Inglés / Computación)
    public ?int $editingExamSessionId = null;

    public string $exam_subject_type = 'ingles';

    public string $exam_date = '';

    public string $exam_start_time = '09:00';

    public string $exam_end_time = '11:00';

    public int|string|null $exam_teacher_id = '';

    public string $exam_location = 'Laboratorio CeCap SURÍ';

    public float|string $exam_fee_amount = '';

    public int $exam_max_capacity = 30;

    public string $exam_notes = '';

    public float|string $set_late_fee_percent = 10;

    public float|string $set_prof_technical_hourly_rate = 10000;

    public float|string $set_prof_soft_skills_flat_rate = 15000;

    public int|string $set_monthly_due_day = 15;

    public array $set_enabled_modules = [];

    public bool $set_mfa_enabled = true;

    public array $set_mfa_required_roles = [];

    public string $edit_mfa_policy = 'heredar_rol';

    public int|string|null $set_director_user_id = '';

    public string $set_director_name = '';

    public string $set_director_title = '';

    public int|string|null $set_academic_coordinator_user_id = '';

    public string $set_academic_coordinator_name = '';

    public string $set_academic_coordinator_title = 'Coordinadora Académica';

    public int|string|null $set_administrative_assistant_user_id = '';

    public string $set_administrative_assistant_name = '';

    public string $set_administrative_assistant_title = 'Asistente Administrativo';

    public int|string|null $set_soft_skills_teacher_user_id = '';

    public string $set_soft_skills_teacher_name = '';

    public string $set_soft_skills_teacher_title = 'Profesora de Habilidades Blandas';

    public string $set_receipt_prefix = 'REC';

    public function mount(): void
    {
        $this->exam_date = now()->addDays(10)->toDateString();
        $this->loadSettings();
    }

    protected function loadSettings(): void
    {
        $s = InstitutionSetting::current();
        $this->set_institution_name = (string) $s->institution_name;
        $this->set_short_name = (string) $s->short_name;
        $this->set_phone = (string) $s->phone;
        $this->set_email = (string) $s->email;
        $this->set_address = (string) ($s->address ?? '');
        $this->set_provisional_days = (int) $s->online_enrollment_provisional_days;
        $this->set_online_notice = (string) $s->online_enrollment_notice;
        $this->set_attention_hours = (string) $s->attention_hours;
        $this->set_gender_policy_message = (string) $s->gender_policy_message;
        $this->set_require_solvency = (bool) $s->require_financial_solvency_for_graduation;
        $this->set_soft_skills_min_attendance = (float) $s->softSkillsMinAttendancePercent();
        $this->set_scholarship_approval_threshold = (float) $s->scholarshipApprovalThreshold();
        $this->set_socioeconomic_brackets = $s->socioeconomicScholarshipBrackets();
        $this->set_english_exam_fee = (float) $s->englishProficiencyExamFee();
        $this->set_computing_exam_fee = (float) $s->computingProficiencyExamFee();
        $this->set_late_fee_percent = (float) $s->lateFeePercent();
        $this->set_prof_technical_hourly_rate = (float) $s->profTechnicalHourlyRate();
        $this->set_prof_soft_skills_flat_rate = (float) $s->profSoftSkillsFlatRate();
        $this->set_monthly_due_day = (int) $s->monthlyDueDay();
        $this->set_enabled_modules = $s->enabled_modules ?? array_fill_keys(array_keys(config('cecap.modules')), true);
        $this->set_mfa_enabled = $s->isMfaEnabled();
        $reqRoles = $s->mfaRequiredRoles();
        $this->set_mfa_required_roles = [];
        foreach (array_keys(config('cecap.roles', [])) as $rk) {
            $this->set_mfa_required_roles[$rk] = in_array($rk, $reqRoles, true);
        }
        $this->set_director_user_id = $s->director_user_id ? (string) $s->director_user_id : '';
        $this->set_director_name = (string) ($s->director_name ?? '');
        $this->set_director_title = (string) ($s->director_title ?: 'Directora General');
        $this->set_academic_coordinator_user_id = $s->academic_coordinator_user_id ? (string) $s->academic_coordinator_user_id : '';
        $this->set_academic_coordinator_name = (string) ($s->academic_coordinator_name ?? '');
        $this->set_academic_coordinator_title = (string) ($s->academic_coordinator_title ?: 'Coordinadora Académica');
        $this->set_administrative_assistant_user_id = $s->administrative_assistant_user_id ? (string) $s->administrative_assistant_user_id : '';
        $this->set_administrative_assistant_name = (string) ($s->administrative_assistant_name ?? '');
        $this->set_administrative_assistant_title = (string) ($s->administrative_assistant_title ?: 'Asistente Administrativo');
        $this->set_soft_skills_teacher_user_id = $s->soft_skills_teacher_user_id ? (string) $s->soft_skills_teacher_user_id : '';
        $this->set_soft_skills_teacher_name = (string) ($s->soft_skills_teacher_name ?? '');
        $this->set_soft_skills_teacher_title = (string) ($s->soft_skills_teacher_title ?: 'Profesora de Habilidades Blandas');
        $this->set_receipt_prefix = (string) $s->receipt_prefix;
    }

    public function addSocioeconomicBracketRow(): void
    {
        $this->set_socioeconomic_brackets[] = [
            'label' => 'Nuevo Tramo',
            'min_net_income' => 0,
            'max_net_income' => '',
            'scholarship_percent' => 0,
        ];
    }

    public function removeSocioeconomicBracketRow(int $idx): void
    {
        if (count($this->set_socioeconomic_brackets) > 1) {
            unset($this->set_socioeconomic_brackets[$idx]);
            $this->set_socioeconomic_brackets = array_values($this->set_socioeconomic_brackets);
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->feedback = null;
        $this->issuedTempPassword = null;
        $this->resetValidation();
    }

    public function updatedNewUserStaffId($value): void
    {
        if (! $value) {
            return;
        }

        $staff = StaffMember::find((int) $value);
        if (! $staff) {
            return;
        }

        $this->new_user_name = $staff->full_name;
        $this->new_user_email = (string) $staff->email;
        $this->new_user_recovery_email = (string) ($staff->recovery_email ?? '');
        $this->new_user_id_num = (string) $staff->identification_number;
        $this->new_user_phone = (string) ($staff->phone ?? '');
    }

    public function updatedCloneStaffId($value): void
    {
        if (! $value) {
            return;
        }

        $staff = StaffMember::find((int) $value);
        if (! $staff) {
            return;
        }

        $this->clone_name = $staff->full_name;
        $this->clone_email = (string) $staff->email;
        $this->clone_id_num = (string) $staff->identification_number;
        $this->clone_phone = (string) ($staff->phone ?? '');
    }

    public function createUser(GovernanceService $governance): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.users.manage'), 403);

        $emailRules = ['required', 'email', 'max:255', 'unique:users,email'];
        if ($governance->requiresInstitutionalEmail($this->new_user_roles)) {
            $emailRules[] = new \App\Rules\InstitutionalEmailDomain();
        } else {
            $emailRules[] = new ValidEmailDomain();
        }

        $this->validate([
            'new_user_name' => ['required', 'string', 'max:140'],
            'new_user_email' => $emailRules,
            'new_user_recovery_email' => ['nullable', 'email', 'max:255', new ValidEmailDomain()],
            'new_user_id_num' => ['required', 'string', 'max:40', 'unique:users,identification_number'],
            'new_user_phone' => ['required', 'string', 'max:30'],
            'new_user_password' => ['required', 'string', 'min:8'],
            'new_user_roles' => ['required', 'array', 'min:1'],
        ]);

        try {
            $governance->assertCanAssignRoles(Auth::user(), $this->new_user_roles);
            $collaborator = $governance->assertCollaboratorRegistered(
                targetRoles: $this->new_user_roles,
                identificationNumber: $this->new_user_id_num,
                email: $this->new_user_email,
                errorKey: 'new_user_id_num'
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $targetKey = $key === 'roles' ? 'new_user_roles' : $key;
                $this->addError($targetKey, $messages[0]);
            }

            return;
        }

        $cleanEmail = strtolower(trim($this->new_user_email));
        $cleanRecovery = filled($this->new_user_recovery_email)
            ? strtolower(trim($this->new_user_recovery_email))
            : ($collaborator?->recovery_email ?: null);

        if ($cleanRecovery && $cleanRecovery === $cleanEmail) {
            $this->addError('new_user_recovery_email', 'El correo de recuperación debe ser distinto al correo de acceso.');

            return;
        }

        $user = User::create([
            'name' => trim($this->new_user_name),
            'email' => $cleanEmail,
            'recovery_email' => $cleanRecovery,
            'identification_type' => $collaborator?->identification_type ?? 'cedula_nacional',
            'identification_number' => trim($this->new_user_id_num),
            'phone' => trim($this->new_user_phone),
            'gender' => 'femenino',
            'password' => Hash::make($this->new_user_password),
            'must_change_password' => true, // Todo usuario nuevo exige cambio obligatorio
            'uses_custom_permissions' => false,
            'is_active' => true,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        if ($collaborator) {
            $staffUpdates = [];
            if (! $collaborator->user_id) {
                $staffUpdates['user_id'] = $user->id;
            }
            if ($cleanRecovery && ! $collaborator->recovery_email) {
                $staffUpdates['recovery_email'] = $cleanRecovery;
            }
            if (! empty($staffUpdates)) {
                $collaborator->update($staffUpdates);
            }
        }

        $user->syncRoles($this->new_user_roles);

        if (in_array('coordinador_categoria', $this->new_user_roles, true) && ! empty($this->new_user_categories)) {
            $sync = [];
            foreach ($this->new_user_categories as $cid) {
                $sync[(int) $cid] = ['is_active' => true, 'assigned_by' => Auth::id()];
            }
            $user->academicCategories()->sync($sync);
        }

        AuditService::log('governance.user_created', 'direccion', $user, null, ['email' => $user->email, 'recovery_email' => $user->recovery_email, 'roles' => $this->new_user_roles, 'must_change_password' => true]);
        $this->reset(['new_user_staff_id', 'new_user_name', 'new_user_email', 'new_user_recovery_email', 'new_user_id_num', 'new_user_phone', 'new_user_categories']);
        $this->new_user_password = GovernanceService::DEFAULT_TEMP_PASSWORD;
        $this->feedback = 'Usuario creado con cambio obligatorio de contraseña y registro de correo de recuperación en su primer ingreso.';
    }

    public function createQuickCategory(): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.users.manage'), 403);

        $this->validate([
            'quick_cat_code' => ['required', 'string', 'max:40', 'unique:academic_categories,code'],
            'quick_cat_name' => ['required', 'string', 'max:140'],
        ]);

        $cat = AcademicCategory::create([
            'code' => strtoupper(trim($this->quick_cat_code)),
            'name' => trim($this->quick_cat_name),
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        AuditService::log('academic.category_created', 'academico', $cat, null, $cat->only(['code', 'name']));

        if ($this->editingUserId) {
            $this->edit_categories[] = $cat->id;
        } else {
            $this->new_user_categories[] = $cat->id;
        }

        $this->reset(['quick_cat_code', 'quick_cat_name']);
        $this->feedback = sprintf('Categoría "%s" creada y preseleccionada para asignar.', $cat->name);
    }

    public function editUserAccess(int $userId): void
    {
        $u = User::findOrFail($userId);
        $this->editingUserId = $u->id;
        $this->edit_name = (string) $u->name;
        $this->edit_email = (string) $u->email;
        $this->edit_recovery_email = (string) ($u->recovery_email ?? '');
        $this->edit_id_num = (string) ($u->identification_number ?? '');
        $this->edit_phone = (string) ($u->phone ?? '');
        $this->edit_linked_staff_id = StaffMember::where('user_id', $u->id)->value('id');
        $this->edit_sync_collaborator = true;
        $this->edit_reason = '';
        $this->edit_roles = $u->getRoleNames()->all();
        $this->edit_mfa_policy = (string) ($u->mfa_policy ?: 'heredar_rol');
        $this->edit_uses_custom = (bool) $u->uses_custom_permissions;
        $this->edit_direct_permissions = $u->uses_custom_permissions
            ? $u->getDirectPermissions()->pluck('name')->all()
            : $u->getAllPermissions()->pluck('name')->all();
        $this->edit_categories = $u->activeAcademicCategoryIds();
        $this->resetValidation();
        $this->feedback = null;
    }

    public function cancelEditUserAccess(): void
    {
        $this->editingUserId = null;
        $this->edit_linked_staff_id = null;
        $this->edit_recovery_email = '';
        $this->edit_mfa_policy = 'heredar_rol';
        $this->edit_reason = '';
        $this->resetValidation();
    }

    public function resetUserMfa(int $userId, \App\Services\MfaService $mfaService): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.users.manage'), 403);
        $target = User::findOrFail($userId);

        if ($target->isSuperAdmin() && ! Auth::user()->isSuperAdmin()) {
            $this->addError('edit_roles', 'Solo un Super Administrador puede restablecer el MFA de otro Super Administrador.');

            return;
        }

        $mfaService->resetUserMfa(Auth::user(), $target, 'Restablecimiento administrativo de MFA desde Dirección');
        $this->feedback = sprintf('MFA de %s restablecido. Deberá escanear un nuevo código QR al iniciar sesión.', $target->name);
    }

    public function saveUserAccess(GovernanceService $governance): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.users.manage'), 403);
        if (! $this->editingUserId) {
            return;
        }

        $target = User::findOrFail($this->editingUserId);

        if ($target->hasRole('super_admin') && ! Auth::user()->hasRole('super_admin')) {
            $this->addError('edit_roles', 'Solo un Super Administrador puede editar la cuenta de otro Super Administrador.');

            return;
        }

        $cleanEmail = strtolower(trim($this->edit_email));
        $cleanRecovery = filled($this->edit_recovery_email) ? strtolower(trim($this->edit_recovery_email)) : null;
        $cleanIdNum = trim($this->edit_id_num);
        $cleanPhone = trim($this->edit_phone);
        $this->edit_email = $cleanEmail;
        $this->edit_id_num = $cleanIdNum;
        $this->edit_phone = $cleanPhone;

        $editEmailRules = ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)];
        if ($governance->requiresInstitutionalEmail($this->edit_roles)) {
            $editEmailRules[] = new \App\Rules\InstitutionalEmailDomain();
        } else {
            $editEmailRules[] = new ValidEmailDomain();
        }

        $this->validate([
            'edit_name' => ['required', 'string', 'max:140'],
            'edit_email' => $editEmailRules,
            'edit_recovery_email' => ['nullable', 'email', 'max:255', new ValidEmailDomain()],
            'edit_id_num' => ['nullable', 'string', 'max:40', Rule::unique('users', 'identification_number')->ignore($target->id)],
            'edit_phone' => ['nullable', 'string', 'max:30'],
            'edit_roles' => ['required', 'array', 'min:1'],
            'edit_mfa_policy' => ['required', 'in:heredar_rol,obligatorio,exento'],
            'edit_reason' => ['nullable', 'string', 'max:500'],
        ], [
            'edit_name.required' => 'El nombre completo del usuario es obligatorio.',
            'edit_email.required' => 'El correo electrónico de acceso es obligatorio.',
            'edit_email.unique' => 'Ese correo electrónico ya pertenece a otro usuario registrado.',
            'edit_id_num.unique' => 'Esa identificación ya pertenece a otro usuario registrado.',
            'edit_roles.required' => 'Debe asignar al menos un rol al usuario.',
            'edit_roles.min' => 'Debe asignar al menos un rol al usuario.',
        ]);

        if ($cleanRecovery && $cleanRecovery === $cleanEmail) {
            $this->addError('edit_recovery_email', 'El correo de recuperación debe ser distinto al correo de acceso.');

            return;
        }

        try {
            $governance->assertCanAssignRoles(Auth::user(), $this->edit_roles, $target);
            $collaborator = $governance->assertCollaboratorRegistered(
                targetRoles: $this->edit_roles,
                identificationNumber: $cleanIdNum !== '' ? $cleanIdNum : $target->identification_number,
                email: $cleanEmail,
                userId: $target->id,
                errorKey: 'edit_roles'
            );
        } catch (ValidationException $e) {
            $this->addError('edit_roles', collect($e->errors())->flatten()->first());

            return;
        }

        $oldValues = [
            'name' => $target->name,
            'email' => $target->email,
            'recovery_email' => $target->recovery_email,
            'identification_number' => $target->identification_number,
            'phone' => $target->phone,
            'roles' => $target->getRoleNames()->all(),
            'mfa_policy' => $target->mfa_policy,
            'uses_custom_permissions' => (bool) $target->uses_custom_permissions,
            'categories' => $target->activeAcademicCategoryIds(),
        ];

        $target->update([
            'name' => trim($this->edit_name),
            'email' => $cleanEmail,
            'recovery_email' => $cleanRecovery,
            'identification_number' => $cleanIdNum !== '' ? $cleanIdNum : $target->identification_number,
            'phone' => $cleanPhone !== '' ? $cleanPhone : $target->phone,
            'mfa_policy' => $this->edit_mfa_policy,
            'uses_custom_permissions' => $this->edit_uses_custom,
            'updated_by' => Auth::id(),
        ]);

        $linkedStaff = $collaborator ?? StaffMember::where('user_id', $target->id)->first();
        if ($linkedStaff) {
            $staffUpdates = [];
            if (! $linkedStaff->user_id) {
                $staffUpdates['user_id'] = $target->id;
            }
            if ($this->edit_sync_collaborator) {
                $staffUpdates['email'] = $cleanEmail;
                $staffUpdates['recovery_email'] = $cleanRecovery;
                if ($cleanPhone !== '') {
                    $staffUpdates['phone'] = $cleanPhone;
                }
            }
            if (! empty($staffUpdates)) {
                $linkedStaff->update($staffUpdates);
            }
        }

        $target->syncRoles($this->edit_roles);

        if ($this->edit_uses_custom) {
            $perms = $this->edit_direct_permissions;
            if (! Auth::user()->hasRole('super_admin')) {
                $perms = array_values(array_diff($perms, ['system.code.manage']));
            }
            $target->syncPermissions($perms);
        } else {
            $target->syncPermissions([]);
        }

        $sync = [];
        foreach ($this->edit_categories as $cid) {
            $sync[(int) $cid] = ['is_active' => true, 'assigned_by' => Auth::id()];
        }
        $target->academicCategories()->sync($sync);

        AuditService::log(
            event: 'governance.user_access_updated',
            module: 'direccion',
            auditable: $target,
            oldValues: $oldValues,
            newValues: [
                'name' => $target->name,
                'email' => $target->email,
                'recovery_email' => $target->recovery_email,
                'identification_number' => $target->identification_number,
                'phone' => $target->phone,
                'roles' => $this->edit_roles,
                'uses_custom_permissions' => $this->edit_uses_custom,
                'categories' => $this->edit_categories,
                'synced_collaborator' => (bool) ($linkedStaff && $this->edit_sync_collaborator),
            ],
            reason: trim($this->edit_reason) !== '' ? trim($this->edit_reason) : 'Actualización de datos y accesos de usuario'
        );

        $this->cancelEditUserAccess();
        $this->feedback = ($linkedStaff && $this->edit_sync_collaborator)
            ? 'Datos del usuario, roles, permisos y expediente de Colaboradores actualizados correctamente.'
            : 'Datos del usuario, roles y permisos actualizados correctamente.';
    }

    public function applyBasePermissions(int $userId, GovernanceService $governance): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.users.manage'), 403);
        $target = User::findOrFail($userId);
        $governance->applyBaseRolePermissions(Auth::user(), $target);
        $this->feedback = sprintf('Permisos base del cargo aplicados a %s.', $target->name);
    }

    public function issueTempPassword(int $userId, GovernanceService $governance): void
    {
        abort_unless($governance->canResetUserPasswords(Auth::user()), 403);
        $target = User::findOrFail($userId);
        try {
            $temp = $governance->issueTemporaryPassword(Auth::user(), $target);
        } catch (ValidationException $e) {
            $this->addError('password', collect($e->errors())->flatten()->first());

            return;
        }
        $this->issuedTempPassword = sprintf('Clave de %s (%s) borrada y restablecida temporalmente a: %s (deberá cambiarla al ingresar)', $target->name, $target->email, $temp);
    }

    public function toggleUserActive(int $userId): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.users.manage'), 403);
        $target = User::findOrFail($userId);
        if ($target->id === Auth::id()) {
            $this->addError('users', 'No puede desactivar su propia cuenta.');

            return;
        }
        if ($target->hasRole('super_admin') && ! Auth::user()->hasRole('super_admin')) {
            $this->addError('users', 'Solo un Super Administrador puede modificar el estado de otro Super Administrador.');

            return;
        }

        $next = ! $target->is_active;
        $target->update([
            'is_active' => $next,
            'deactivated_at' => $next ? null : now(),
            'deactivated_by' => $next ? null : Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        AuditService::log($next ? 'governance.user_activated' : 'governance.user_deactivated', 'direccion', $target);
        $this->feedback = $next ? 'Usuario reactivado.' : 'Usuario inactivado (sin borrado físico).';
    }

    public function cloneUserPermissions(GovernanceService $governance): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.users.manage'), 403);

        $this->validate([
            'clone_source_user_id' => ['required', 'integer', 'exists:users,id'],
            'clone_name' => ['required', 'string', 'max:140'],
            'clone_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'clone_id_num' => ['required', 'string', 'max:40', 'unique:users,identification_number'],
            'clone_phone' => ['required', 'string', 'max:30'],
            'clone_temp_password' => ['required', 'string', 'min:8'],
        ]);

        $source = User::findOrFail($this->clone_source_user_id);

        try {
            $cloned = $governance->cloneUserPermissionsToNewUser(
                actor: Auth::user(),
                sourceUser: $source,
                newUserData: [
                    'name' => trim($this->clone_name),
                    'email' => strtolower(trim($this->clone_email)),
                    'identification_number' => trim($this->clone_id_num),
                    'phone' => trim($this->clone_phone),
                ],
                temporaryPassword: $this->clone_temp_password
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->reset(['clone_staff_id', 'clone_name', 'clone_email', 'clone_id_num', 'clone_phone', 'clone_temp_password']);
        $this->feedback = sprintf('Permisos clonados de forma segura al nuevo usuario %s (exige cambio de contraseña al entrar).', $cloned->email);
    }

    public function addPicklistItem(): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.picklists.manage'), 403);

        $this->validate([
            'pick_group' => ['required', 'string', 'max:80'],
            'pick_code' => ['required', 'string', 'max:80'],
            'pick_label' => ['required', 'string', 'max:160'],
        ]);

        $item = Picklist::firstOrCreate(
            ['group_key' => $this->pick_group, 'code' => strtolower(trim($this->pick_code))],
            ['label' => trim($this->pick_label), 'sort_order' => 100, 'is_active' => true, 'is_system' => false]
        );

        AuditService::log('picklist.added', 'direccion', $item);
        $this->reset(['pick_code', 'pick_label']);
        $this->feedback = 'Valor de catálogo agregado correctamente.';
    }

    public function togglePicklistActive(int $id): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.picklists.manage'), 403);
        $item = Picklist::findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);
        AuditService::log('picklist.toggled', 'direccion', $item, null, ['is_active' => $item->is_active]);
    }

    public function saveSettings(): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.settings.manage'), 403);

        $this->validate([
            'set_institution_name' => ['required', 'string', 'max:200'],
            'set_short_name' => ['required', 'string', 'max:80'],
            'set_provisional_days' => ['required', 'integer', 'min:1', 'max:60'],
            'set_online_notice' => ['required', 'string', 'min:10'],
            'set_attention_hours' => ['required', 'string', 'min:5'],
            'set_gender_policy_message' => ['required', 'string', 'min:10'],
            'set_receipt_prefix' => ['required', 'string', 'max:15'],
            'set_soft_skills_min_attendance' => ['required', 'numeric', 'min:0', 'max:100'],
            'set_scholarship_approval_threshold' => ['required', 'numeric', 'min:1', 'max:100'],
            'set_english_exam_fee' => ['required', 'numeric', 'min:0'],
            'set_computing_exam_fee' => ['required', 'numeric', 'min:0'],
            'set_socioeconomic_brackets' => ['required', 'array', 'min:1'],
            'set_socioeconomic_brackets.*.label' => ['required', 'string', 'max:100'],
            'set_socioeconomic_brackets.*.min_net_income' => ['required', 'numeric', 'min:0'],
            'set_socioeconomic_brackets.*.max_net_income' => ['nullable', 'numeric', 'min:0'],
            'set_socioeconomic_brackets.*.scholarship_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'set_late_fee_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'set_prof_technical_hourly_rate' => ['required', 'numeric', 'min:0'],
            'set_prof_soft_skills_flat_rate' => ['required', 'numeric', 'min:0'],
            'set_monthly_due_day' => ['required', 'integer', 'min:1', 'max:28'],
            'set_director_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'set_director_name' => ['nullable', 'string', 'max:140'],
            'set_director_title' => ['nullable', 'string', 'max:140'],
            'set_academic_coordinator_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'set_academic_coordinator_name' => ['nullable', 'string', 'max:140'],
            'set_academic_coordinator_title' => ['nullable', 'string', 'max:140'],
            'set_administrative_assistant_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'set_administrative_assistant_name' => ['nullable', 'string', 'max:140'],
            'set_administrative_assistant_title' => ['nullable', 'string', 'max:140'],
            'set_soft_skills_teacher_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'set_soft_skills_teacher_name' => ['nullable', 'string', 'max:140'],
            'set_soft_skills_teacher_title' => ['nullable', 'string', 'max:140'],
        ]);

        $setting = InstitutionSetting::query()->firstOrFail();
        $old = $setting->only([
            'online_enrollment_provisional_days',
            'online_enrollment_notice',
            'attention_hours',
            'gender_policy_message',
            'soft_skills_min_attendance_percent',
            'scholarship_direction_approval_threshold',
            'socioeconomic_scholarship_brackets',
            'english_proficiency_exam_fee',
            'computing_proficiency_exam_fee',
            'late_fee_percent',
            'prof_technical_hourly_rate',
            'prof_soft_skills_flat_rate',
            'monthly_due_day',
            'director_user_id',
            'director_name',
            'director_title',
            'academic_coordinator_user_id',
            'academic_coordinator_name',
            'academic_coordinator_title',
            'administrative_assistant_user_id',
            'administrative_assistant_name',
            'administrative_assistant_title',
            'soft_skills_teacher_user_id',
            'soft_skills_teacher_name',
            'soft_skills_teacher_title',
            'enabled_modules',
        ]);

        $modulesMap = [];
        foreach (array_keys(config('cecap.modules')) as $modKey) {
            $modulesMap[$modKey] = (bool) ($this->set_enabled_modules[$modKey] ?? false);
        }
        $modulesMap['direccion'] = true; // Nunca bloquear el panel de dirección

        $mfaRoles = [];
        $currentMfaRoles = $setting->mfaRequiredRoles();
        foreach (array_keys(config('cecap.roles', [])) as $rk) {
            if ($rk === 'super_admin' && ! Auth::user()->isSuperAdmin()) {
                // Solo Super Admin puede activar/desactivar MFA para super_admin
                if (in_array('super_admin', $currentMfaRoles, true)) {
                    $mfaRoles[] = 'super_admin';
                }

                continue;
            }
            if (! empty($this->set_mfa_required_roles[$rk])) {
                $mfaRoles[] = $rk;
            }
        }

        $cleanSoftSkillsMin = round((float) $this->set_soft_skills_min_attendance, 2);
        $cleanThreshold = round((float) $this->set_scholarship_approval_threshold, 2);
        $cleanEnglishFee = round((float) $this->set_english_exam_fee, 2);
        $cleanComputingFee = round((float) $this->set_computing_exam_fee, 2);
        $cleanLateFee = round((float) $this->set_late_fee_percent, 2);
        $cleanProfTechRate = round((float) $this->set_prof_technical_hourly_rate, 2);
        $cleanProfHbRate = round((float) $this->set_prof_soft_skills_flat_rate, 2);
        $cleanDueDay = max(1, min(28, (int) $this->set_monthly_due_day));

        $cleanBrackets = collect($this->set_socioeconomic_brackets)
            ->map(fn (array $b) => [
                'label' => trim((string) ($b['label'] ?? 'Tramo')),
                'min_net_income' => round(max(0.0, (float) ($b['min_net_income'] ?? 0)), 2),
                'max_net_income' => ($b['max_net_income'] !== '' && $b['max_net_income'] !== null)
                    ? round(max(0.0, (float) $b['max_net_income']), 2)
                    : null,
                'scholarship_percent' => round(max(0.0, min(100.0, (float) ($b['scholarship_percent'] ?? 0))), 2),
            ])
            ->sortBy('min_net_income')
            ->values()
            ->all();

        $setting->update([
            'institution_name' => trim($this->set_institution_name),
            'short_name' => trim($this->set_short_name),
            'phone' => trim($this->set_phone),
            'email' => trim($this->set_email),
            'address' => trim($this->set_address),
            'online_enrollment_provisional_days' => $this->set_provisional_days,
            'online_enrollment_notice' => trim($this->set_online_notice),
            'attention_hours' => trim($this->set_attention_hours),
            'gender_policy_message' => trim($this->set_gender_policy_message),
            'require_financial_solvency_for_graduation' => $this->set_require_solvency,
            'soft_skills_min_attendance_percent' => $cleanSoftSkillsMin,
            'scholarship_direction_approval_threshold' => $cleanThreshold,
            'socioeconomic_scholarship_brackets' => $cleanBrackets,
            'english_proficiency_exam_fee' => $cleanEnglishFee,
            'computing_proficiency_exam_fee' => $cleanComputingFee,
            'late_fee_percent' => $cleanLateFee,
            'prof_technical_hourly_rate' => $cleanProfTechRate,
            'prof_soft_skills_flat_rate' => $cleanProfHbRate,
            'monthly_due_day' => $cleanDueDay,
            'enabled_modules' => $modulesMap,
            'mfa_enabled' => $this->set_mfa_enabled,
            'mfa_required_roles' => array_values(array_unique($mfaRoles)),
            'director_user_id' => filled($this->set_director_user_id) ? (int) $this->set_director_user_id : null,
            'director_name' => trim($this->set_director_name) ?: 'Dirección General CeCap',
            'director_title' => trim($this->set_director_title) ?: 'Directora General',
            'academic_coordinator_user_id' => filled($this->set_academic_coordinator_user_id) ? (int) $this->set_academic_coordinator_user_id : null,
            'academic_coordinator_name' => filled($this->set_academic_coordinator_name) ? trim($this->set_academic_coordinator_name) : null,
            'academic_coordinator_title' => trim($this->set_academic_coordinator_title) ?: 'Coordinadora Académica',
            'administrative_assistant_user_id' => filled($this->set_administrative_assistant_user_id) ? (int) $this->set_administrative_assistant_user_id : null,
            'administrative_assistant_name' => filled($this->set_administrative_assistant_name) ? trim($this->set_administrative_assistant_name) : null,
            'administrative_assistant_title' => trim($this->set_administrative_assistant_title) ?: 'Asistente Administrativo',
            'soft_skills_teacher_user_id' => filled($this->set_soft_skills_teacher_user_id) ? (int) $this->set_soft_skills_teacher_user_id : null,
            'soft_skills_teacher_name' => filled($this->set_soft_skills_teacher_name) ? trim($this->set_soft_skills_teacher_name) : null,
            'soft_skills_teacher_title' => trim($this->set_soft_skills_teacher_title) ?: 'Profesora de Habilidades Blandas',
            'receipt_prefix' => strtoupper(trim($this->set_receipt_prefix)),
            'updated_by' => Auth::id(),
        ]);

        InstitutionSetting::clearCache();
        $this->set_socioeconomic_brackets = $cleanBrackets;

        AuditService::log('settings.updated', 'direccion', $setting, $old, [
            'online_enrollment_provisional_days' => $this->set_provisional_days,
            'soft_skills_min_attendance_percent' => $cleanSoftSkillsMin,
            'scholarship_direction_approval_threshold' => $cleanThreshold,
            'socioeconomic_scholarship_brackets' => $cleanBrackets,
            'english_proficiency_exam_fee' => $cleanEnglishFee,
            'computing_proficiency_exam_fee' => $cleanComputingFee,
            'late_fee_percent' => $cleanLateFee,
            'prof_technical_hourly_rate' => $cleanProfTechRate,
            'prof_soft_skills_flat_rate' => $cleanProfHbRate,
            'monthly_due_day' => $cleanDueDay,
            'mfa_enabled' => $this->set_mfa_enabled,
            'mfa_required_roles' => array_values(array_unique($mfaRoles)),
            'director_user_id' => $setting->director_user_id,
            'director_name' => $setting->director_name,
            'academic_coordinator_user_id' => $setting->academic_coordinator_user_id,
            'academic_coordinator_name' => $setting->academic_coordinator_name,
            'administrative_assistant_user_id' => $setting->administrative_assistant_user_id,
            'administrative_assistant_name' => $setting->administrative_assistant_name,
            'soft_skills_teacher_user_id' => $setting->soft_skills_teacher_user_id,
            'soft_skills_teacher_name' => $setting->soft_skills_teacher_name,
            'enabled_modules' => $modulesMap,
        ]);

        $this->feedback = 'Configuración institucional (Tab 5), tabla socioeconómica, tarifas de suficiencia y firmantes actualizados.';
    }

    public function saveProficiencyExamSession(SocioeconomicAndExamService $service): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.settings.manage'), 403);

        $this->validate([
            'exam_subject_type' => ['required', 'in:ingles,computacion'],
            'exam_date' => ['required', 'date'],
            'exam_start_time' => ['required', 'date_format:H:i'],
            'exam_end_time' => ['required', 'date_format:H:i'],
            'exam_teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'exam_location' => ['nullable', 'string', 'max:160'],
            'exam_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'exam_max_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'exam_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $session = $service->saveExamSession(
                subjectType: $this->exam_subject_type,
                examDate: $this->exam_date,
                startTime: $this->exam_start_time,
                endTime: $this->exam_end_time,
                teacherId: filled($this->exam_teacher_id) ? (int) $this->exam_teacher_id : null,
                location: $this->exam_location,
                feeAmount: ($this->exam_fee_amount !== '' && $this->exam_fee_amount !== null) ? (float) $this->exam_fee_amount : null,
                maxCapacity: (int) $this->exam_max_capacity,
                notes: $this->exam_notes,
                editingSessionId: $this->editingExamSessionId
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $msgs) {
                $this->addError($k, $msgs[0]);
            }

            return;
        }

        $this->cancelEditExamSession();
        $this->feedback = sprintf(
            'Fecha de Examen de Suficiencia de %s guardada: %s (%s–%s) sin choques.',
            $session->subjectLabel(),
            $session->exam_date?->format('d/m/Y') ?? '',
            $session->start_time,
            $session->end_time
        );
    }

    public function startEditExamSession(int $id): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.settings.manage'), 403);
        $s = ProficiencyExamSession::findOrFail($id);
        $this->editingExamSessionId = $s->id;
        $this->exam_subject_type = $s->subject_type;
        $this->exam_date = $s->exam_date?->toDateString() ?? '';
        $this->exam_start_time = $s->start_time;
        $this->exam_end_time = $s->end_time;
        $this->exam_teacher_id = $s->teacher_id ? (string) $s->teacher_id : '';
        $this->exam_location = (string) ($s->location ?? '');
        $this->exam_fee_amount = $s->fee_amount !== null ? (string) ((float) $s->fee_amount) : '';
        $this->exam_max_capacity = (int) $s->max_capacity;
        $this->exam_notes = (string) ($s->notes ?? '');
        $this->resetValidation();
    }

    public function cancelEditExamSession(): void
    {
        $this->editingExamSessionId = null;
        $this->exam_subject_type = 'ingles';
        $this->exam_date = now()->addDays(10)->toDateString();
        $this->exam_start_time = '09:00';
        $this->exam_end_time = '11:00';
        $this->exam_teacher_id = '';
        $this->exam_location = 'Laboratorio CeCap SURÍ';
        $this->exam_fee_amount = '';
        $this->exam_max_capacity = 30;
        $this->exam_notes = '';
        $this->resetValidation();
    }

    public function toggleExamSessionActive(int $id): void
    {
        abort_unless(Auth::user()->hasEffectivePermission('direccion.settings.manage'), 403);
        $s = ProficiencyExamSession::findOrFail($id);
        if (! $s->is_active) {
            // Al reactivar, validar que no choque día con el otro tipo de examen
            $otherType = $s->subject_type === ProficiencyExamSession::TYPE_ENGLISH
                ? ProficiencyExamSession::TYPE_COMPUTING
                : ProficiencyExamSession::TYPE_ENGLISH;
            $conflict = ProficiencyExamSession::where('is_active', true)
                ->where('subject_type', $otherType)
                ->whereDate('exam_date', $s->exam_date?->toDateString())
                ->exists();
            if ($conflict) {
                $this->addError('exam_date', 'No se puede reactivar: ya existe un examen activo de la otra materia en esa misma fecha.');

                return;
            }
        }
        $s->update(['is_active' => ! $s->is_active]);
        AuditService::log('direction.proficiency_exam_session_toggled', 'direccion', $s, null, ['is_active' => $s->is_active]);
    }

    public function render()
    {
        $auditQuery = AuditLog::query()->latest('id');
        if ($this->audit_module_filter !== '') {
            $auditQuery->where('module', $this->audit_module_filter);
        }

        return view('livewire.direction-page', [
            'kpis' => [
                'students' => Student::count(),
                'enrollments_confirmed' => Enrollment::whereIn('status', ['confirmada', 'en_curso', 'finalizada', 'graduada'])->count(),
                'enrollments_pending' => Enrollment::whereIn('status', ['preinscrita', 'documentacion_pendiente'])->count(),
                'total_collected' => (float) PaymentReceipt::where('status', 'emitido')->sum('total_amount'),
                'pending_receivables' => (float) FeeCharge::whereIn('status', ['pendiente', 'parcial'])->get()->sum(fn ($c) => $c->balance),
                'graduations' => GraduationRecord::where('status', 'emitido')->count(),
            ],
            'users' => User::with(['roles', 'academicCategories'])->orderBy('id')->get(),
            'teachers' => User::role('profesora')->where('is_active', true)->orderBy('name')->get(),
            'examSessions' => ProficiencyExamSession::with('teacher')->orderBy('exam_date')->orderBy('start_time')->get(),
            'collaborators' => StaffMember::where('status', 'activo')->orderBy('first_name')->get(),
            'rolesCatalog' => config('cecap.roles'),
            'allPermissions' => Permission::orderBy('name')->pluck('name')->all(),
            'categories' => AcademicCategory::orderBy('name')->get(),
            'auditLogs' => $auditQuery->limit(80)->get(),
            'picklists' => Picklist::orderBy('group_key')->orderBy('sort_order')->get(),
            'provinces' => CrProvince::withCount('cantons')->orderBy('code')->get(),
            'modulesCatalog' => config('cecap.modules'),
            'isSuperAdmin' => Auth::user()->hasRole('super_admin'),
            'canCodeManage' => Auth::user()->hasEffectivePermission('system.code.manage'),
        ]);
    }
}
