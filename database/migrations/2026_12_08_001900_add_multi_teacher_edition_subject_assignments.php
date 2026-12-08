<?php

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
        Schema::table('course_editions', function (Blueprint $table) {
            $table->boolean('has_multiple_teachers')->default(false)->after('teacher_id');
        });

        Schema::create('edition_subject_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_edition_id')->constrained('course_editions')->restrictOnDelete();
            $table->foreignId('course_subject_id')->nullable()->constrained('course_subjects')->restrictOnDelete();
            $table->string('block_title', 180)->nullable();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['course_edition_id', 'is_active'], 'edition_subj_assign_edition_idx');
            $table->index(['teacher_id', 'is_active'], 'edition_subj_assign_teacher_idx');
        });

        Schema::table('edition_schedules', function (Blueprint $table) {
            $table->foreignId('edition_subject_assignment_id')
                ->nullable()
                ->after('course_edition_id')
                ->constrained('edition_subject_assignments')
                ->nullOnDelete();
        });

        // Sembrar permiso aditivo en roles autorizados (Opción A: Coordinación de Área + Dirección + Coordinación Académica + Super Admin)
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $perm = Permission::findOrCreate('academico.edition_subjects.manage', 'web');
            foreach (['super_admin', 'direccion', 'coordinacion_academica', 'coordinador_categoria'] as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if ($role && ! $role->hasPermissionTo($perm)) {
                    $role->givePermissionTo($perm);
                }
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::table('edition_schedules', function (Blueprint $table) {
            $table->dropConstrainedForeignId('edition_subject_assignment_id');
        });

        Schema::dropIfExists('edition_subject_assignments');

        Schema::table('course_editions', function (Blueprint $table) {
            $table->dropColumn('has_multiple_teachers');
        });
    }
};
