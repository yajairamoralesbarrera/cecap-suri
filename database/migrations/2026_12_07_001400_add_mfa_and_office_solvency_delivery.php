<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public const DEFAULT_MFA_REQUIRED_ROLES = [
        'direccion',
        'secretaria',
        'administracion_caja',
        'coordinacion_academica',
        'coordinador_categoria',
        'profesora',
    ];

    public function up(): void
    {
        // 1. Configuración institucional de MFA parametrizable (NO incluye super_admin ni alumna por defecto)
        Schema::table('institution_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('institution_settings', 'mfa_enabled')) {
                $table->boolean('mfa_enabled')->default(true)->after('enabled_modules');
            }
            if (! Schema::hasColumn('institution_settings', 'mfa_required_roles')) {
                $table->json('mfa_required_roles')->nullable()->after('mfa_enabled');
            }
        });

        DB::table('institution_settings')
            ->whereNull('mfa_required_roles')
            ->update([
                'mfa_enabled' => true,
                'mfa_required_roles' => json_encode(self::DEFAULT_MFA_REQUIRED_ROLES),
            ]);

        // 2. Campos MFA por usuario (política individual heredar_rol | obligatorio | exento + secreto TOTP cifrado + códigos de respaldo)
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'mfa_policy')) {
                $table->string('mfa_policy', 20)->default('heredar_rol')->after('must_change_password');
            }
            if (! Schema::hasColumn('users', 'mfa_secret')) {
                $table->text('mfa_secret')->nullable()->after('mfa_policy');
            }
            if (! Schema::hasColumn('users', 'mfa_recovery_codes')) {
                $table->json('mfa_recovery_codes')->nullable()->after('mfa_secret');
            }
            if (! Schema::hasColumn('users', 'mfa_confirmed_at')) {
                $table->timestamp('mfa_confirmed_at')->nullable()->after('mfa_recovery_codes');
            }
        });

        // 3. Registro de constancia de solvencia entregada físicamente en oficina CeCap (cuando Finanzas está apagado o como respaldo)
        Schema::table('enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollments', 'office_solvency_delivered')) {
                $table->boolean('office_solvency_delivered')->default(false)->after('documents_complete');
            }
            if (! Schema::hasColumn('enrollments', 'office_solvency_recorded_by')) {
                $table->foreignId('office_solvency_recorded_by')->nullable()->after('office_solvency_delivered')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('enrollments', 'office_solvency_recorded_at')) {
                $table->timestamp('office_solvency_recorded_at')->nullable()->after('office_solvency_recorded_by');
            }
            if (! Schema::hasColumn('enrollments', 'office_solvency_notes')) {
                $table->string('office_solvency_notes', 500)->nullable()->after('office_solvency_recorded_at');
            }
        });

        // 4. Permiso granular graduacion.solvency_certificate.record para Directora, Coord. Académica, Coord. Área, Secretaría y Asist. Adm.
        if (class_exists(Permission::class) && class_exists(Role::class)) {
            $gradViewPerm = Permission::findOrCreate('graduacion.view', 'web');
            $officeSolvencyPerm = Permission::findOrCreate('graduacion.solvency_certificate.record', 'web');

            foreach (['super_admin', 'direccion', 'coordinacion_academica', 'coordinador_categoria', 'secretaria', 'administracion_caja'] as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if ($role) {
                    $role->givePermissionTo([$gradViewPerm, $officeSolvencyPerm]);
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Migración aditiva: se preservan datos de seguridad y registros históricos.
    }
};
