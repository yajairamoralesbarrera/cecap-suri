<?php

use App\Models\InstitutionSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'recovery_email')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('recovery_email', 255)->nullable()->after('email')->index('idx_users_recovery_email');
            });
        }

        if (Schema::hasTable('staff_members') && ! Schema::hasColumn('staff_members', 'recovery_email')) {
            Schema::table('staff_members', function (Blueprint $table) {
                $table->string('recovery_email', 255)->nullable()->after('email');
            });
        }

        if (Schema::hasTable('institution_settings') && ! Schema::hasColumn('institution_settings', 'staff_email_domain')) {
            Schema::table('institution_settings', function (Blueprint $table) {
                $table->string('staff_email_domain', 120)->default('proyectosuri.org')->after('email');
            });
            InstitutionSetting::clearCache();
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $resetPerm = Permission::findOrCreate('security.passwords.reset', 'web');

            foreach (['super_admin', 'direccion', 'coordinacion_academica', 'secretaria', 'administracion_caja'] as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if ($role) {
                    $role->givePermissionTo($resetPerm);
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('institution_settings') && Schema::hasColumn('institution_settings', 'staff_email_domain')) {
            Schema::table('institution_settings', function (Blueprint $table) {
                $table->dropColumn('staff_email_domain');
            });
            InstitutionSetting::clearCache();
        }

        if (Schema::hasTable('staff_members') && Schema::hasColumn('staff_members', 'recovery_email')) {
            Schema::table('staff_members', function (Blueprint $table) {
                $table->dropColumn('recovery_email');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'recovery_email')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('idx_users_recovery_email');
                $table->dropColumn('recovery_email');
            });
        }
    }
};
