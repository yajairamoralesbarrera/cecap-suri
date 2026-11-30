<?php

use App\Models\InstitutionSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('institution_settings')) {
            Schema::table('institution_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('institution_settings', 'administrative_assistant_user_id')) {
                    $table->foreignId('administrative_assistant_user_id')
                        ->nullable()
                        ->after('academic_coordinator_title')
                        ->constrained('users');
                }
                if (! Schema::hasColumn('institution_settings', 'administrative_assistant_name')) {
                    $table->string('administrative_assistant_name', 160)
                        ->nullable()
                        ->after('administrative_assistant_user_id');
                }
                if (! Schema::hasColumn('institution_settings', 'administrative_assistant_title')) {
                    $table->string('administrative_assistant_title', 120)
                        ->default('Asistente Administrativo')
                        ->after('administrative_assistant_name');
                }
            });

            InstitutionSetting::clearCache();
        }

        if (Schema::hasTable('imas_monthly_letters')) {
            Schema::table('imas_monthly_letters', function (Blueprint $table) {
                if (! Schema::hasColumn('imas_monthly_letters', 'signer_role')) {
                    $table->string('signer_role', 40)->default('directora')->after('observations');
                }
                if (! Schema::hasColumn('imas_monthly_letters', 'signer_name')) {
                    $table->string('signer_name', 160)->nullable()->after('signer_role');
                }
                if (! Schema::hasColumn('imas_monthly_letters', 'signer_title')) {
                    $table->string('signer_title', 120)->nullable()->after('signer_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('imas_monthly_letters')) {
            Schema::table('imas_monthly_letters', function (Blueprint $table) {
                $cols = array_filter(['signer_role', 'signer_name', 'signer_title'], fn ($c) => Schema::hasColumn('imas_monthly_letters', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('institution_settings')) {
            Schema::table('institution_settings', function (Blueprint $table) {
                if (Schema::hasColumn('institution_settings', 'administrative_assistant_user_id')) {
                    $table->dropConstrainedForeignId('administrative_assistant_user_id');
                }
                $cols = array_filter(['administrative_assistant_name', 'administrative_assistant_title'], fn ($c) => Schema::hasColumn('institution_settings', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
            InstitutionSetting::clearCache();
        }
    }
};
