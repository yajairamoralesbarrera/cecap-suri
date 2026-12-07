<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (class_exists(Role::class) && class_exists(Permission::class)) {
            $viewPerm = Permission::findOrCreate('imas.view', 'web');
            $managePerm = Permission::findOrCreate('imas.manage', 'web');

            $role = Role::where('name', 'coordinacion_academica')->where('guard_name', 'web')->first();
            if ($role) {
                $role->givePermissionTo([$viewPerm, $managePerm]);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Migración aditiva: se conserva el permiso en entornos productivos salvo revocación explícita.
    }
};
