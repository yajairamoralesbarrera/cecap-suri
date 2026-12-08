<?php

use App\Models\Picklist;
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
        Schema::table('enrollments', function (Blueprint $table) {
            $table->string('dropout_reason_code', 80)->nullable()->after('capacity_decision_code');
            $table->text('dropout_notes')->nullable()->after('dropout_reason_code');
            $table->timestamp('dropped_out_at')->nullable()->after('dropout_notes');
            $table->foreignId('dropped_out_by')->nullable()->after('dropped_out_at')->constrained('users')->nullOnDelete();

            $table->index(['course_edition_id', 'status'], 'enrollments_edition_status_idx');
            $table->index(['status', 'dropout_reason_code'], 'enrollments_dropout_reason_idx');
        });

        Schema::table('edition_schedules', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('aprobada')->after('makeup_reason');
            $table->foreignId('approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->string('approval_notes', 255)->nullable()->after('approved_at');

            $table->index(['is_makeup', 'approval_status'], 'edition_schedules_makeup_approval_idx');
        });

        // Catálogo Picklist de Motivos de Deserción de Alumnas
        $dropoutReasons = [
            ['situacion_economica', 'Situación económica o dificultad de transporte'],
            ['motivo_laboral', 'Oportunidad laboral o choque con horario de trabajo'],
            ['motivo_familiar', 'Responsabilidades familiares o cuido de dependientes'],
            ['motivo_salud', 'Situación de salud o incapacidad médica'],
            ['cambio_domicilio', 'Cambio de domicilio o traslado de zona'],
            ['inasistencias_reiteradas', 'Inasistencias reiteradas sin justificación'],
            ['dificultad_academica', 'Dificultad académica o cambio de interés formativo'],
            ['perdida_beca_imas', 'Pérdida o ajuste de patrocinio / beca IMAS'],
            ['otro_motivo_desercion', 'Otro motivo (detallado en observaciones)'],
        ];

        foreach ($dropoutReasons as $idx => [$code, $label]) {
            Picklist::firstOrCreate(
                ['group_key' => 'dropout_reason', 'code' => $code],
                [
                    'label' => $label,
                    'sort_order' => ($idx + 1) * 10,
                    'is_active' => true,
                    'is_system' => true,
                ]
            );
        }

        // Permiso de autorización de Clases de Reposición solicitadas por profesoras
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $perm = Permission::findOrCreate('academico.makeup.approve', 'web');
            $acadView = Permission::findOrCreate('academico.view', 'web');
            $authorizerRoles = [
                'super_admin',
                'direccion',
                'coordinacion_academica',
                'coordinador_categoria',
                'secretaria',
                'administracion_caja',
            ];
            foreach ($authorizerRoles as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if ($role) {
                    $role->givePermissionTo($perm);
                    if ($roleName === 'administracion_caja') {
                        $role->givePermissionTo($acadView);
                    }
                }
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::table('edition_schedules', function (Blueprint $table) {
            $table->dropIndex('edition_schedules_makeup_approval_idx');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approval_notes', 'approved_at', 'approval_status']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropIndex('enrollments_dropout_reason_idx');
            $table->dropIndex('enrollments_edition_status_idx');
            $table->dropConstrainedForeignId('dropped_out_by');
            $table->dropColumn(['dropped_out_at', 'dropout_notes', 'dropout_reason_code']);
        });
    }
};
