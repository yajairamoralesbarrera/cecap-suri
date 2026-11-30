<?php

use App\Models\InstitutionSetting;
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
        if (! Schema::hasTable('imas_disbursements')) {
            Schema::create('imas_disbursements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students');
                $table->foreignId('enrollment_id')->nullable()->constrained('enrollments');
                $table->foreignId('payer_id')->nullable()->constrained('payers');
                $table->smallInteger('period_year');
                $table->smallInteger('period_month');
                $table->string('category', 40);
                $table->string('concept', 255)->nullable();
                $table->decimal('approved_amount', 12, 2)->default(0);
                $table->decimal('deposited_amount', 12, 2)->default(0);
                $table->date('deposit_date')->nullable();
                $table->string('bank_reference', 120)->nullable();
                $table->string('imas_file_number', 80)->nullable();
                $table->string('status', 30)->default('abonado');
                $table->text('void_reason')->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->foreignId('voided_by')->nullable()->constrained('users');
                $table->foreignId('linked_receipt_id')->nullable()->constrained('payment_receipts');
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users');
                $table->foreignId('updated_by')->nullable()->constrained('users');
                $table->timestamps();

                $table->index(['period_year', 'period_month'], 'idx_imas_disb_period');
                $table->index(['student_id', 'period_year', 'period_month'], 'idx_imas_disb_student_period');
                $table->index(['category', 'status'], 'idx_imas_disb_category_status');
            });
        }

        if (! Schema::hasTable('imas_monthly_letters')) {
            Schema::create('imas_monthly_letters', function (Blueprint $table) {
                $table->id();
                $table->string('letter_number', 40)->unique();
                $table->foreignId('student_id')->constrained('students');
                $table->foreignId('enrollment_id')->nullable()->constrained('enrollments');
                $table->smallInteger('period_year');
                $table->smallInteger('period_month');
                $table->integer('total_sessions')->default(0);
                $table->integer('present_count')->default(0);
                $table->integer('late_count')->default(0);
                $table->integer('excused_count')->default(0);
                $table->integer('absent_count')->default(0);
                $table->decimal('attendance_percent', 5, 2)->default(0);
                $table->integer('soft_skills_attended')->default(0);
                $table->integer('soft_skills_total')->default(0);
                $table->text('observations')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users');
                $table->timestamps();

                $table->unique(['student_id', 'period_year', 'period_month'], 'uniq_imas_letter_student_period');
                $table->index(['period_year', 'period_month'], 'idx_imas_letter_period');
            });
        }

        // Triggers PostgreSQL de Cero Borrado Físico
        if (DB::getDriverName() === 'pgsql') {
            $functionExists = DB::selectOne("SELECT 1 FROM pg_proc WHERE proname = 'cecap_forbid_physical_delete'");
            if ($functionExists) {
                foreach (['imas_disbursements', 'imas_monthly_letters'] as $tbl) {
                    DB::unprepared("DROP TRIGGER IF EXISTS trg_no_delete_{$tbl} ON {$tbl};");
                    DB::unprepared("
                        CREATE TRIGGER trg_no_delete_{$tbl}
                        BEFORE DELETE ON {$tbl}
                        FOR EACH ROW
                        EXECUTE FUNCTION cecap_forbid_physical_delete();
                    ");
                }
            }
        }

        // Habilitar módulo 'imas' en institution_settings existentes
        if (Schema::hasTable('institution_settings')) {
            $settingsRows = DB::table('institution_settings')->get();
            foreach ($settingsRows as $row) {
                $modules = json_decode((string) $row->enabled_modules, true);
                if (! is_array($modules)) {
                    $modules = [];
                }
                if (! array_key_exists('imas', $modules)) {
                    $modules['imas'] = true;
                    DB::table('institution_settings')
                        ->where('id', $row->id)
                        ->update(['enabled_modules' => json_encode($modules)]);
                }
            }
            InstitutionSetting::clearCache();
        }

        // Registrar permisos imas.view / imas.manage y asignarlos a roles existentes sin borrar permisos actuales
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $viewPerm = Permission::findOrCreate('imas.view', 'web');
            $managePerm = Permission::findOrCreate('imas.manage', 'web');

            $fullRoles = ['super_admin', 'direccion', 'administracion_caja', 'secretaria'];
            foreach ($fullRoles as $roleName) {
                $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
                if ($role) {
                    $role->givePermissionTo([$viewPerm, $managePerm]);
                }
            }

            $coordRole = Role::where('name', 'coordinacion_academica')->where('guard_name', 'web')->first();
            if ($coordRole) {
                $coordRole->givePermissionTo($viewPerm);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_no_delete_imas_monthly_letters ON imas_monthly_letters;');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_no_delete_imas_disbursements ON imas_disbursements;');
        }

        Schema::dropIfExists('imas_monthly_letters');
        Schema::dropIfExists('imas_disbursements');
    }
};
