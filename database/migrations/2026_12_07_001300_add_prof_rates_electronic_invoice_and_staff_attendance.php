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
    public function up(): void
    {
        // 1. Tarifas parametrizables institucionales para Servicios Profesionales (Clase Técnica / Hora y Habilidades Blandas Tarifa Única)
        Schema::table('institution_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('institution_settings', 'prof_technical_hourly_rate')) {
                $table->decimal('prof_technical_hourly_rate', 12, 2)->default(10000.00)->after('late_fee_percent');
            }
            if (! Schema::hasColumn('institution_settings', 'prof_soft_skills_flat_rate')) {
                $table->decimal('prof_soft_skills_flat_rate', 12, 2)->default(15000.00)->after('prof_technical_hourly_rate');
            }
        });

        DB::table('institution_settings')
            ->whereNull('prof_technical_hourly_rate')
            ->update(['prof_technical_hourly_rate' => 10000.00]);

        DB::table('institution_settings')
            ->whereNull('prof_soft_skills_flat_rate')
            ->update(['prof_soft_skills_flat_rate' => 15000.00]);

        // 2. Tarifas específicas opcionales por contrato de Servicios Profesionales
        Schema::table('staff_contracts', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_contracts', 'technical_hourly_rate')) {
                $table->decimal('technical_hourly_rate', 12, 2)->nullable()->after('gross_salary_or_rate');
            }
            if (! Schema::hasColumn('staff_contracts', 'soft_skills_flat_rate')) {
                $table->decimal('soft_skills_flat_rate', 12, 2)->nullable()->after('technical_hourly_rate');
            }
        });

        // 3. Desglose de horas/sesiones y Factura Electrónica CR adjunta y validada en staff_payments
        Schema::table('staff_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_payments', 'technical_hours')) {
                $table->decimal('technical_hours', 8, 2)->default(0)->after('gross_amount');
            }
            if (! Schema::hasColumn('staff_payments', 'technical_hourly_rate')) {
                $table->decimal('technical_hourly_rate', 12, 2)->nullable()->after('technical_hours');
            }
            if (! Schema::hasColumn('staff_payments', 'soft_skills_sessions')) {
                $table->unsignedInteger('soft_skills_sessions')->default(0)->after('technical_hourly_rate');
            }
            if (! Schema::hasColumn('staff_payments', 'soft_skills_flat_rate')) {
                $table->decimal('soft_skills_flat_rate', 12, 2)->nullable()->after('soft_skills_sessions');
            }
            if (! Schema::hasColumn('staff_payments', 'electronic_invoice_number')) {
                $table->string('electronic_invoice_number', 60)->nullable()->after('hacienda_electronic_invoice_key');
            }
            if (! Schema::hasColumn('staff_payments', 'electronic_invoice_attachment_id')) {
                $table->foreignId('electronic_invoice_attachment_id')->nullable()->after('electronic_invoice_number')->constrained('record_attachments')->nullOnDelete();
            }
            if (! Schema::hasColumn('staff_payments', 'electronic_invoice_xml_attachment_id')) {
                $table->foreignId('electronic_invoice_xml_attachment_id')->nullable()->after('electronic_invoice_attachment_id')->constrained('record_attachments')->nullOnDelete();
            }
            if (! Schema::hasColumn('staff_payments', 'electronic_invoice_sha256')) {
                $table->string('electronic_invoice_sha256', 64)->nullable()->index()->after('electronic_invoice_xml_attachment_id');
            }
            if (! Schema::hasColumn('staff_payments', 'electronic_invoice_issuer_id')) {
                $table->string('electronic_invoice_issuer_id', 40)->nullable()->after('electronic_invoice_sha256');
            }
            if (! Schema::hasColumn('staff_payments', 'electronic_invoice_total_xml')) {
                $table->decimal('electronic_invoice_total_xml', 12, 2)->nullable()->after('electronic_invoice_issuer_id');
            }
            if (! Schema::hasColumn('staff_payments', 'electronic_invoice_validated_at')) {
                $table->timestamp('electronic_invoice_validated_at')->nullable()->after('electronic_invoice_total_xml');
            }
            if (! Schema::hasColumn('staff_payments', 'electronic_invoice_validation_notes')) {
                $table->string('electronic_invoice_validation_notes', 500)->nullable()->after('electronic_invoice_validated_at');
            }
        });

        // 4. Tabla de Asistencia de Profesoras con flujo de validación (Dirección / Coordinación / Secretaría / Asistente Adm.)
        if (! Schema::hasTable('staff_attendances')) {
            Schema::create('staff_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnUpdate()->restrictOnDelete();
                $table->foreignId('course_edition_id')->nullable()->constrained('course_editions')->cascadeOnUpdate()->nullOnDelete();
                $table->string('class_type', 30)->default('clase_tecnica'); // clase_tecnica | habilidades_blandas
                $table->date('attendance_date');
                $table->string('start_time', 10)->nullable();
                $table->string('end_time', 10)->nullable();
                $table->decimal('hours_worked', 6, 2)->default(1.00);
                $table->string('topic', 255)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
                $table->string('validation_status', 20)->default('pendiente'); // pendiente | validada | rechazada | anulada
                $table->foreignId('validated_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
                $table->timestamp('validated_at')->nullable();
                $table->string('validation_notes', 500)->nullable();
                $table->foreignId('staff_payment_id')->nullable()->constrained('staff_payments')->cascadeOnUpdate()->nullOnDelete();
                $table->timestamps();

                $table->index(['staff_member_id', 'attendance_date']);
                $table->index(['validation_status', 'attendance_date']);
                $table->index(['staff_member_id', 'validation_status', 'staff_payment_id'], 'staff_att_member_val_pay_idx');
            });

            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::unprepared('
                    DROP TRIGGER IF EXISTS trg_no_delete_staff_attendances ON staff_attendances;
                    CREATE TRIGGER trg_no_delete_staff_attendances
                    BEFORE DELETE ON staff_attendances
                    FOR EACH ROW EXECUTE FUNCTION cecap_forbid_physical_delete();
                ');
            }
        }

        // 5. Nuevos permisos granulares para registro y validación de asistencia docente (aditivos)
        if (class_exists(Permission::class) && class_exists(Role::class)) {
            $personalViewPerm = Permission::findOrCreate('personal.view', 'web');
            $recordPerm = Permission::findOrCreate('personal.attendance.record', 'web');
            $validatePerm = Permission::findOrCreate('personal.attendance.validate', 'web');

            foreach (['super_admin', 'direccion', 'secretaria', 'administracion_caja', 'coordinacion_academica'] as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if ($role) {
                    $role->givePermissionTo([$personalViewPerm, $recordPerm, $validatePerm]);
                }
            }

            $profRole = Role::where('name', 'profesora')->where('guard_name', 'web')->first();
            if ($profRole) {
                $profRole->givePermissionTo([$recordPerm]);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Migración aditiva: no se eliminan tablas ni columnas con datos históricos.
    }
};
