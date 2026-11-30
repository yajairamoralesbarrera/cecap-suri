<?php

use App\Livewire\DirectionPage;
use App\Models\AuditLog;
use App\Models\InstitutionSetting;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\User;
use App\Services\GovernanceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('boots cleanly with only superadmin@cecap.or.cr, 8 roles, and zero fictional data', function () {
    expect(User::count())->toBe(1);
    expect(Role::count())->toBe(8);
    expect(Student::count())->toBe(0);

    $superAdmin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    expect(Hash::check('Y4y4&K1k3', $superAdmin->password))->toBeTrue();
    expect($superAdmin->can('system.code.manage'))->toBeTrue();

    // Ningún otro rol tiene system.code.manage
    foreach (Role::where('name', '!=', 'super_admin')->get() as $role) {
        expect($role->hasPermissionTo('system.code.manage'))->toBeFalse();
    }
});

it('forces newly created users with must_change_password=true to /cambiar-contrasena', function () {
    $newUser = User::create([
        'name' => 'Secretaria Nueva',
        'email' => 'sec.nueva@cecap.or.cr',
        'identification_number' => '1-5555-6666',
        'phone' => '8812-3456',
        'password' => Hash::make('TempClave2026!'),
        'must_change_password' => true,
        'is_active' => true,
    ]);
    $newUser->assignRole('secretaria');

    $this->actingAs($newUser)
        ->get('/panel')
        ->assertRedirect('/cambiar-contrasena');

    // Al ingresar por primera vez, exigir correo de recuperación si aún no tiene uno
    $this->actingAs($newUser)
        ->post('/cambiar-contrasena', [
            'current_password' => 'TempClave2026!',
            'password' => 'NuevaSegura2026!',
            'password_confirmation' => 'NuevaSegura2026!',
        ])
        ->assertSessionHasErrors('recovery_email');

    $this->actingAs($newUser)
        ->post('/cambiar-contrasena', [
            'recovery_email' => 'sec.nueva.personal@gmail.com',
            'current_password' => 'TempClave2026!',
            'password' => 'NuevaSegura2026!',
            'password_confirmation' => 'NuevaSegura2026!',
        ])
        ->assertRedirect('/panel');

    $freshUser = $newUser->fresh();
    expect($freshUser->must_change_password)->toBeFalse();
    expect($freshUser->recovery_email)->toBe('sec.nueva.personal@gmail.com');
});

it('supports dual password recovery by personal data with rate limiting and audit trail', function () {
    $user = User::create([
        'name' => 'Alumna Recuperación',
        'email' => 'recup@cecap.or.cr',
        'identification_number' => '1-7777-8888',
        'phone' => '8999-1234',
        'password' => Hash::make('ViejaClave2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $user->assignRole('alumna');

    // Fallo de datos personales queda auditado
    $this->post('/recuperar-contrasena/identidad', [
        'identity_email' => 'recup@cecap.or.cr',
        'identification_number' => '9-9999-9999',
        'phone' => '8999-1234',
    ])->assertSessionHasErrors('identity_email');

    expect(AuditLog::where('event', 'security.recovery_identity_failed')->exists())->toBeTrue();

    // Validación correcta redirige a restablecer contraseña con token válido
    $resp = $this->post('/recuperar-contrasena/identidad', [
        'identity_email' => 'recup@cecap.or.cr',
        'identification_number' => '1-7777-8888',
        'phone' => '8999-1234',
    ]);
    $resp->assertRedirect();
    expect($resp->headers->get('Location'))->toContain('/restablecer-contrasena/');
    expect(AuditLog::where('event', 'security.recovery_identity_verified')->exists())->toBeTrue();
});

it('enforces admin/superadmin role guards, safe cloning, custom permissions, and global module toggles', function () {
    $superAdmin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();
    $direccion = User::create([
        'name' => 'Directora',
        'email' => 'dir@cecap.or.cr',
        'identification_number' => '1-8000-0001',
        'phone' => '8800-0001',
        'password' => Hash::make('DirPass2026!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $direccion->assignRole('direccion');

    $governance = app(GovernanceService::class);

    // Dirección NO puede otorgar super_admin
    expect(fn () => $governance->assertCanAssignRoles($direccion, ['super_admin']))
        ->toThrow(ValidationException::class);

    // Clonación exige correo distinto
    expect(fn () => $governance->cloneUserPermissionsToNewUser($superAdmin, $direccion, [
        'name' => 'Clon',
        'email' => 'dir@cecap.or.cr',
        'identification_number' => '1-8000-0002',
        'phone' => '8800-0002',
    ], 'TempPass2026!'))->toThrow(ValidationException::class);

    // Clonación exige que la persona exista primero en Colaboradores (todo rol distinto a super_admin)
    expect(fn () => $governance->cloneUserPermissionsToNewUser($superAdmin, $direccion, [
        'name' => 'Subdirectora',
        'email' => 'subdir@cecap.or.cr',
        'identification_number' => '1-8000-0002',
        'phone' => '8800-0002',
    ], 'TempPass2026!'))->toThrow(ValidationException::class);

    $staffSubdir = StaffMember::create([
        'staff_code' => StaffMember::nextCode(),
        'staff_role_type' => 'staff',
        'first_name' => 'Subdirectora',
        'last_name' => 'CeCap',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-8000-0002',
        'email' => 'subdir@cecap.or.cr',
        'phone' => '8800-0002',
        'birth_date' => '1985-03-20',
        'status' => 'activo',
        'created_by' => $superAdmin->id,
    ]);

    // Clonación válida crea usuario nuevo con must_change_password=true, mismos roles y enlaza Colaborador
    $cloned = $governance->cloneUserPermissionsToNewUser($superAdmin, $direccion, [
        'name' => 'Subdirectora',
        'email' => 'subdir@cecap.or.cr',
        'identification_number' => '1-8000-0002',
        'phone' => '8800-0002',
    ], 'TempPass2026!');

    expect($cloned->must_change_password)->toBeTrue();
    expect($cloned->hasRole('direccion'))->toBeTrue();
    expect($staffSubdir->fresh()->user_id)->toBe($cloned->id);

    // El único rol exento de estar en Colaboradores es super_admin
    Livewire::actingAs($superAdmin)
        ->test(DirectionPage::class)
        ->set('new_user_name', 'Soporte Super Admin')
        ->set('new_user_email', 'soporte.sa@cecap.or.cr')
        ->set('new_user_id_num', '1-8000-0099')
        ->set('new_user_phone', '8800-0099')
        ->set('new_user_password', 'SuperAdmin2026!')
        ->set('new_user_roles', ['super_admin'])
        ->call('createUser')
        ->assertHasNoErrors();

    $secondSuperAdmin = User::where('email', 'soporte.sa@cecap.or.cr')->firstOrFail();
    expect($secondSuperAdmin->hasRole('super_admin'))->toBeTrue();

    // Si a ese Super Admin (que no está en Colaboradores) se le intenta añadir otro rol, se bloquea
    Livewire::actingAs($superAdmin)
        ->test(DirectionPage::class)
        ->call('editUserAccess', $secondSuperAdmin->id)
        ->set('edit_roles', ['super_admin', 'secretaria'])
        ->call('saveUserAccess')
        ->assertHasErrors('edit_roles');

    // Desactivación global de módulo bloquea acceso
    $setting = InstitutionSetting::current();
    $modules = $setting->enabled_modules;
    $modules['actividades'] = false;
    $setting->update(['enabled_modules' => $modules]);
    InstitutionSetting::clearCache();

    $this->actingAs($direccion)->get('/actividades')->assertForbidden();
});

it('auto-provisions alumna role on /registro self-registration', function () {
    $this->post('/registro', [
        'first_name' => 'Camila',
        'last_name' => 'Vega',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '1-9123-4567',
        'email' => 'camila.vega@correo.cr',
        'phone' => '8711-2233',
        'password' => 'ClaveSegura2026!',
        'password_confirmation' => 'ClaveSegura2026!',
    ])->assertRedirect('/panel');

    $user = User::where('email', 'camila.vega@correo.cr')->firstOrFail();
    expect($user->hasRole('alumna'))->toBeTrue();
    expect($user->hasEffectivePermission('portal.alumna.view'))->toBeTrue();
    expect(Student::where('user_id', $user->id)->exists())->toBeTrue();
});

it('allows editing user email, phone, name, and roles in DirectionPage and syncs linked collaborator', function () {
    $superAdmin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $staff = StaffMember::create([
        'staff_code' => StaffMember::nextCode(),
        'staff_role_type' => 'profesora',
        'first_name' => 'Yajaira',
        'last_name' => 'Morales',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '8-0172-0968',
        'email' => 'yajaira.morales@correo.cecap',
        'phone' => '8888-9999',
        'birth_date' => '1988-05-15',
        'status' => 'activo',
        'created_by' => $superAdmin->id,
    ]);

    $user = User::create([
        'name' => 'YAJAIRA MORALES BARRERA',
        'email' => 'yajaira.morales@correo.cecap',
        'identification_type' => 'cedula_nacional',
        'identification_number' => '8-0172-0968',
        'phone' => '8888-9999',
        'gender' => 'femenino',
        'password' => bcrypt('TempPass2026!'),
        'must_change_password' => false,
        'is_active' => true,
        'created_by' => $superAdmin->id,
    ]);
    $user->syncRoles(['profesora']);
    $staff->update(['user_id' => $user->id]);

    Livewire::actingAs($superAdmin)
        ->test(DirectionPage::class)
        ->call('editUserAccess', $user->id)
        ->assertSet('edit_email', 'yajaira.morales@correo.cecap')
        ->assertSet('edit_linked_staff_id', $staff->id)
        ->set('edit_email', 'yajaira.morales@proyectosuri.org')
        ->set('edit_recovery_email', 'yajaira.personal@gmail.com')
        ->set('edit_phone', '8777-1122')
        ->set('edit_roles', ['profesora', 'coordinador_categoria'])
        ->set('edit_reason', 'Corrección de correo institucional')
        ->call('saveUserAccess')
        ->assertHasNoErrors();

    $user->refresh();
    $staff->refresh();

    expect($user->email)->toBe('yajaira.morales@proyectosuri.org');
    expect($user->recovery_email)->toBe('yajaira.personal@gmail.com');
    expect($user->phone)->toBe('8777-1122');
    expect($user->hasRole('coordinador_categoria'))->toBeTrue();
    expect($staff->email)->toBe('yajaira.morales@proyectosuri.org');
    expect($staff->recovery_email)->toBe('yajaira.personal@gmail.com');
    expect($staff->phone)->toBe('8777-1122');
});

it('allows Dirección, Coordinadora Académica, and Asistente Administrativo to reset passwords to CeCap1234* and enforces @proyectosuri.org for staff', function () {
    $superAdmin = User::where('email', 'superadmin@cecap.or.cr')->firstOrFail();

    $direccion = User::create([
        'name' => 'Directora SURÍ',
        'email' => 'directora@proyectosuri.org',
        'password' => Hash::make('Original123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $direccion->assignRole('direccion');

    $coord = User::create([
        'name' => 'Coordinadora Académica',
        'email' => 'coordinacion@proyectosuri.org',
        'password' => Hash::make('Original123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $coord->assignRole('coordinacion_academica');

    $asistente = User::create([
        'name' => 'Asistente Administrativo',
        'email' => 'asistente@proyectosuri.org',
        'password' => Hash::make('Original123!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $asistente->assignRole('secretaria');

    $profa = User::create([
        'name' => 'Profesora Destino',
        'email' => 'profa.destino@proyectosuri.org',
        'recovery_email' => 'profa.personal@gmail.com',
        'password' => Hash::make('ClaveAnterior99!'),
        'must_change_password' => false,
        'is_active' => true,
    ]);
    $profa->assignRole('profesora');

    // Los 3 perfiles autorizados pueden borrar la clave y asignar automáticamente CeCap1234* desde /panel
    foreach ([$direccion, $coord, $asistente] as $actor) {
        $profa->update(['password' => Hash::make('OtraClave88!'), 'must_change_password' => false]);

        Livewire::actingAs($actor)
            ->test(\App\Livewire\PanelPage::class)
            ->set('reset_user_id', $profa->id)
            ->call('resetUserPassword')
            ->assertHasNoErrors()
            ->assertSee('CeCap1234*');

        $profa->refresh();
        expect(Hash::check('CeCap1234*', $profa->password))->toBeTrue();
        expect($profa->must_change_password)->toBeTrue();
    }

    // Profesora NO puede borrar claves de otros usuarios
    Livewire::actingAs($profa)
        ->test(\App\Livewire\PanelPage::class)
        ->set('reset_user_id', $asistente->id)
        ->call('resetUserPassword')
        ->assertForbidden();

    // Rechazar dominio distinto a @proyectosuri.org al editar usuario interno
    Livewire::actingAs($superAdmin)
        ->test(DirectionPage::class)
        ->call('editUserAccess', $profa->id)
        ->set('edit_email', 'profa@gmail.com')
        ->call('saveUserAccess')
        ->assertHasErrors('edit_email');
});

