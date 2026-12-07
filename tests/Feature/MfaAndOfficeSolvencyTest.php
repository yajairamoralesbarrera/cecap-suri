<?php

use App\Livewire\DirectionPage;
use App\Livewire\GraduationPage;
use App\Models\AcademicCategory;
use App\Models\AcademicModality;
use App\Models\AcademicShift;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseEdition;
use App\Models\GradeRecord;
use App\Models\GraduationRecord;
use App\Models\InstitutionSetting;
use App\Models\Student;
use App\Models\StudentLifecycleEvent;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\GraduationService;
use App\Services\MfaService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('enables MFA by default for the 6 internal operational roles and keeps super_admin and alumna exempt by default', function () {
    $settings = InstitutionSetting::current();

    expect($settings->isMfaEnabled())->toBeTrue();
    expect($settings->mfaRequiredRoles())->toEqualCanonicalizing([
        'direccion',
        'secretaria',
        'administracion_caja',
        'coordinacion_academica',
        'coordinador_categoria',
        'profesora',
    ]);
    expect($settings->mfaRequiredRoles())->not->toContain('super_admin');
    expect($settings->mfaRequiredRoles())->not->toContain('alumna');
    expect(Permission::count())->toBe(42);

    $mfa = app(MfaService::class);

    // Super Admin ingresa directo sin MFA (hasta que el usuario solicite activarlo)
    $this->post('/login', [
        'email' => 'superadmin@cecap.or.cr',
        'password' => 'Y4y4&K1k3',
    ])->assertRedirect(route('panel'));

    $this->get('/panel')->assertOk();
    $this->post('/logout');

    // Alumna también ingresa directo sin MFA por defecto
    $alumna = User::create([
        'name' => 'Alumna Prueba MFA',
        'email' => 'alumna.mfa@proyectosuri.org',
        'password' => Hash::make('Alumna2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $alumna->assignRole('alumna');

    expect($mfa->userRequiresMfa($alumna))->toBeFalse();

    $this->post('/login', [
        'email' => 'alumna.mfa@proyectosuri.org',
        'password' => 'Alumna2026!',
    ])->assertRedirect(route('panel'));

    $this->get('/panel')->assertOk();
});

it('enforces full TOTP MFA setup, challenge, and one-time recovery codes for internal roles', function () {
    $mfa = app(MfaService::class);

    $secretaria = User::create([
        'name' => 'Secretaría MFA',
        'email' => 'secretaria.mfa@proyectosuri.org',
        'password' => Hash::make('Secre2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $secretaria->assignRole('secretaria');

    expect($mfa->userRequiresMfa($secretaria))->toBeTrue();

    // 1. Primer inicio de sesión redirige obligatoriamente a /mfa/configurar
    $this->post('/login', [
        'email' => 'secretaria.mfa@proyectosuri.org',
        'password' => 'Secre2026!',
    ])->assertRedirect(route('mfa.setup'));

    // Mientras no complete MFA, no puede entrar a /panel
    $this->get('/panel')->assertRedirect(route('mfa.setup'));

    // Abrir /mfa/configurar genera el secreto pendiente y muestra el QR SVG
    $this->get('/mfa/configurar')
        ->assertOk()
        ->assertSee('Configurar Verificación en Dos Pasos (MFA)');

    $secretaria->refresh();
    $pendingSecret = $mfa->decryptSecret($secretaria);
    expect($pendingSecret)->not->toBeNull();

    // Código inválido es rechazado
    $this->post('/mfa/configurar', ['code' => '000000'])
        ->assertSessionHasErrors('code');

    // Código TOTP válido activa MFA y entrega 8 códigos de respaldo en la vista
    $validCode = $mfa->computeTotp($pendingSecret);
    $confirmResponse = $this->post('/mfa/configurar', ['code' => $validCode])
        ->assertOk()
        ->assertSee('MFA Activado — Guarde sus Códigos de Respaldo');

    $recoveryCodes = $confirmResponse->viewData('recoveryCodes');
    expect($recoveryCodes)->toHaveCount(8);

    $secretaria->refresh();
    expect($mfa->hasConfirmedMfa($secretaria))->toBeTrue();
    $this->get('/panel')->assertOk();

    // 2. Segundo inicio de sesión redirige a /mfa/verificar y acepta código de respaldo de un solo uso
    $this->post('/logout');

    $this->post('/login', [
        'email' => 'secretaria.mfa@proyectosuri.org',
        'password' => 'Secre2026!',
    ])->assertRedirect(route('mfa.challenge'));

    $this->get('/panel')->assertRedirect(route('mfa.challenge'));
    $this->get('/mfa/verificar')->assertOk()->assertSee('Confirme su Identidad');

    $firstRecovery = $recoveryCodes[0];
    $this->post('/mfa/verificar', ['code' => $firstRecovery])
        ->assertRedirect(route('panel'));

    $this->get('/panel')->assertOk();

    // Reutilizar el mismo código de respaldo debe fallar en el siguiente inicio de sesión
    $this->post('/logout');
    $this->post('/login', [
        'email' => 'secretaria.mfa@proyectosuri.org',
        'password' => 'Secre2026!',
    ])->assertRedirect(route('mfa.challenge'));

    $this->post('/mfa/verificar', ['code' => $firstRecovery])
        ->assertSessionHasErrors('code');

    // Código TOTP válido sí desbloquea
    $this->post('/mfa/verificar', ['code' => $mfa->computeTotp($mfa->decryptSecret($secretaria))])
        ->assertRedirect(route('panel'));
});

it('lets Super Admin and Dirección parametrize MFA per role and per user while protecting super_admin from Dirección', function () {
    $superAdmin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $direccion = User::create([
        'name' => 'Directora CeCap',
        'email' => 'directora.mfa@proyectosuri.org',
        'password' => Hash::make('Direc2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $direccion->assignRole('direccion');

    $profesora = User::create([
        'name' => 'Profesora Taller',
        'email' => 'profe.mfa@proyectosuri.org',
        'identification_number' => '1-4444-5555',
        'phone' => '8888-4455',
        'password' => Hash::make('Profe2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $profesora->assignRole('profesora');

    \App\Models\StaffMember::create([
        'staff_code' => \App\Models\StaffMember::nextCode(),
        'user_id' => $profesora->id,
        'staff_type' => 'profesora',
        'first_name' => 'Profesora',
        'last_name' => 'Taller',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-4444-5555',
        'email' => 'profe.mfa@proyectosuri.org',
        'phone' => '8888-4455',
        'status' => 'activo',
        'created_by' => $superAdmin->id,
    ]);

    $mfa = app(MfaService::class);
    $secret = $mfa->ensurePendingSecret($profesora);
    $mfa->confirmSetup($profesora, $mfa->computeTotp($secret));
    expect($mfa->hasConfirmedMfa($profesora->fresh()))->toBeTrue();

    // Dirección puede parametrizar MFA por rol en Tab 5, pero NO puede forzar MFA sobre super_admin
    $this->actingAs($direccion);
    Livewire::test(DirectionPage::class)
        ->set('tab', 'settings')
        ->set('set_mfa_enabled', true)
        ->set('set_mfa_required_roles', [
            'super_admin' => true,
            'direccion' => true,
            'secretaria' => true,
            'administracion_caja' => false,
            'coordinacion_academica' => false,
            'coordinador_categoria' => false,
            'profesora' => false,
            'alumna' => false,
        ])
        ->call('saveSettings')
        ->assertHasNoErrors();

    $settings = InstitutionSetting::current();
    expect($settings->mfaRequiredRoles())->toContain('direccion');
    expect($settings->mfaRequiredRoles())->toContain('secretaria');
    expect($settings->mfaRequiredRoles())->not->toContain('super_admin');
    expect($settings->mfaRequiredRoles())->not->toContain('profesora');

    // Dirección puede asignar excepción/obligatoriedad individual a una profesora y restablecer su MFA
    Livewire::test(DirectionPage::class)
        ->set('tab', 'users')
        ->call('editUserAccess', $profesora->id)
        ->set('edit_mfa_policy', 'exento')
        ->call('saveUserAccess')
        ->assertHasNoErrors();

    expect($profesora->fresh()->mfa_policy)->toBe('exento');
    expect($mfa->userRequiresMfa($profesora->fresh()))->toBeFalse();

    Livewire::test(DirectionPage::class)
        ->set('tab', 'users')
        ->call('resetUserMfa', $profesora->id)
        ->assertHasNoErrors();

    expect($mfa->hasConfirmedMfa($profesora->fresh()))->toBeFalse();

    // Dirección NO puede restablecer MFA de super_admin
    Livewire::test(DirectionPage::class)
        ->set('tab', 'users')
        ->call('resetUserMfa', $superAdmin->id)
        ->assertHasErrors('edit_roles');

    // Super Admin SÍ puede asignar política individual obligatoria si así lo decide
    $this->actingAs($superAdmin);
    Livewire::test(DirectionPage::class)
        ->set('tab', 'users')
        ->call('editUserAccess', $profesora->id)
        ->set('edit_mfa_policy', 'obligatorio')
        ->call('saveUserAccess')
        ->assertHasNoErrors();

    expect($mfa->userRequiresMfa($profesora->fresh()))->toBeTrue();
});

it('switches Graduation to Office Solvency Delivery mode when Finanzas is disabled and lets authorized office roles mark delivery', function () {
    $admin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    // Crear los roles autorizados para recibir constancia de solvencia en oficina
    $secretaria = User::create([
        'name' => 'Secretaría Oficina',
        'email' => 'sec.solv@proyectosuri.org',
        'password' => Hash::make('Secre2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $secretaria->assignRole('secretaria');

    $coordArea = User::create([
        'name' => 'Coordinadora de Área',
        'email' => 'carea.solv@proyectosuri.org',
        'password' => Hash::make('Carea2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $coordArea->assignRole('coordinador_categoria');

    $asistente = User::create([
        'name' => 'Asistente Administrativo',
        'email' => 'asist.solv@proyectosuri.org',
        'password' => Hash::make('Asist2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $asistente->assignRole('administracion_caja');

    $profesora = User::create([
        'name' => 'Profesora Sin Permiso Solvencia',
        'email' => 'prof.solv@proyectosuri.org',
        'password' => Hash::make('Profe2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $profesora->assignRole('profesora');

    foreach ([$secretaria, $coordArea, $asistente] as $officeUser) {
        expect($officeUser->hasEffectivePermission('graduacion.view'))->toBeTrue();
        expect($officeUser->hasEffectivePermission('graduacion.solvency_certificate.record'))->toBeTrue();
    }
    expect($profesora->hasEffectivePermission('graduacion.solvency_certificate.record'))->toBeFalse();

    // Apagar el módulo Finanzas y Caja desde Configuración (manteniendo exigencia de solvencia activa)
    $this->actingAs($admin);
    $setting = InstitutionSetting::query()->firstOrFail();
    $modules = $setting->enabled_modules ?? [];
    $modules['finanzas'] = false;
    $setting->update([
        'enabled_modules' => $modules,
        'require_financial_solvency_for_graduation' => true,
    ]);
    InstitutionSetting::clearCache();

    expect(InstitutionSetting::current()->isModuleEnabled('finanzas'))->toBeFalse();

    // Crear curso, cohorte y matricular alumna: NO debe generar cargos en Caja
    $cat = AcademicCategory::create(['code' => 'CAT-SOLV', 'name' => 'Belleza', 'created_by' => $admin->id]);
    $shift = AcademicShift::create(['code' => 'MAN-SOLV', 'name' => 'Mañana', 'start_time' => '08:00', 'end_time' => '12:00']);
    $mod = AcademicModality::create(['code' => 'PRES-SOLV', 'name' => 'Presencial']);

    $course = Course::create([
        'academic_category_id' => $cat->id,
        'code' => 'BEL-101',
        'name' => 'Estética Integral',
        'program_type' => 'curso_corto',
        'min_passing_grade' => 70,
        'min_attendance_percent' => 80,
        'required_documents' => ['cedula_dimex'],
        'created_by' => $admin->id,
    ]);

    $edition = CourseEdition::create([
        'course_id' => $course->id,
        'code' => 'BEL-2026-S',
        'name' => 'Cohorte Solvencia Oficina',
        'shift_id' => $shift->id,
        'modality_id' => $mod->id,
        'start_date' => '2026-08-01',
        'end_date' => '2026-11-30',
        'max_capacity' => 20,
        'enrollment_fee' => 15000,
        'monthly_fee' => 25000,
        'installments_count' => 2,
        'status' => 'abierta',
        'created_by' => $admin->id,
    ]);

    $student = Student::create([
        'student_code' => Student::nextCode(),
        'first_name' => 'Camila',
        'last_name' => 'Solís',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-8888-9999',
        'email' => 'camila.solis@proyectosuri.org',
        'phone' => '8888-9999',
        'gender' => 'femenino',
        'birth_date' => '1997-04-15',
        'education_level' => 'bachillerato_secundaria',
        'status' => 'activo',
        'created_by' => $admin->id,
    ]);

    $enrollment = app(EnrollmentService::class)->createPresencialEnrollment($student, $edition, ['cedula_dimex'], true);
    expect($enrollment->feeCharges()->count())->toBe(0);

    // Registrar nota aprobatoria (90) y asistencia 100%
    GradeRecord::create([
        'enrollment_id' => $enrollment->id,
        'student_id' => $student->id,
        'evaluation_name' => 'Evaluación Final',
        'weight_percent' => 100,
        'score' => 90,
        'recorded_by' => $admin->id,
    ]);
    AttendanceRecord::create([
        'enrollment_id' => $enrollment->id,
        'student_id' => $student->id,
        'course_edition_id' => $edition->id,
        'session_date' => '2026-11-20',
        'status' => 'presente',
        'recorded_by' => $admin->id,
    ]);

    // Evaluar elegibilidad: debe pedir solvencia física en oficina y bloquear aprobación directa
    $gradService = app(GraduationService::class);
    $evalBefore = $gradService->evaluateEligibility($enrollment->fresh());

    expect($evalBefore['solvency_mode'])->toBe('oficina');
    expect($evalBefore['min_grade'])->toBe(70.0);
    expect($evalBefore['grade_passed'])->toBeTrue();
    expect($evalBefore['attendance_passed'])->toBeTrue();
    expect($evalBefore['office_solvency_delivered'])->toBeFalse();
    expect($evalBefore['eligible'])->toBeFalse();
    expect($evalBefore['needs_office_solvency'])->toBeTrue();

    expect(fn () => $gradService->approveForDraftAct($enrollment->fresh(), false, null, $admin))
        ->toThrow(ValidationException::class, 'constancia de solvencia en oficina');

    // Profesora NO puede registrar entrega de solvencia en oficina
    $this->actingAs($profesora);
    Livewire::test(GraduationPage::class)
        ->call('startRecordOfficeSolvency', $enrollment->id)
        ->assertForbidden();

    // Secretaría SÍ puede abrir /graduacion y marcar la solvencia entregada en oficina con nota de referencia
    $this->actingAs($secretaria);
    $this->get('/graduacion')
        ->assertOk()
        ->assertSee('Modo Solvencia en Oficina CeCap');

    Livewire::test(GraduationPage::class)
        ->call('startRecordOfficeSolvency', $enrollment->id)
        ->set('office_solvency_notes', 'Constancia Xero #INV-0421 entregada en recepción')
        ->call('saveOfficeSolvencyDelivery')
        ->assertHasNoErrors();

    $enrollment->refresh();
    expect($enrollment->office_solvency_delivered)->toBeTrue();
    expect($enrollment->office_solvency_recorded_by)->toBe($secretaria->id);
    expect($enrollment->office_solvency_notes)->toBe('Constancia Xero #INV-0421 entregada en recepción');

    expect(AuditLog::where('event', 'graduation.office_solvency_delivered')->exists())->toBeTrue();
    expect(StudentLifecycleEvent::where('enrollment_id', $enrollment->id)->where('event_type', 'solvencia_oficina_entregada')->exists())->toBeTrue();

    // Ahora la alumna es elegible y puede aprobarse y graduarse sin error
    $evalAfter = $gradService->evaluateEligibility($enrollment);
    expect($evalAfter['eligible'])->toBeTrue();
    expect($evalAfter['is_solvent'])->toBeTrue();

    $this->actingAs($admin);
    Livewire::test(GraduationPage::class)
        ->call('approveCandidateDirect', $enrollment->id)
        ->assertHasNoErrors();

    expect(GraduationRecord::where('enrollment_id', $enrollment->id)->where('status', 'borrador')->exists())->toBeTrue();
});
