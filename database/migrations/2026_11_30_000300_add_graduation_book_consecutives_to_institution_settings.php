<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('institution_settings', 'graduation_current_tomo')) {
                $table->string('graduation_current_tomo', 30)->default('I')->after('monthly_due_day');
            }
            if (! Schema::hasColumn('institution_settings', 'graduation_current_folio')) {
                $table->string('graduation_current_folio', 30)->default('01')->after('graduation_current_tomo');
            }
            if (! Schema::hasColumn('institution_settings', 'graduation_next_asiento')) {
                $table->unsignedInteger('graduation_next_asiento')->default(1)->after('graduation_current_folio');
            }
            if (! Schema::hasColumn('institution_settings', 'graduation_act_prefix')) {
                $table->string('graduation_act_prefix', 30)->default('ACTA')->after('graduation_next_asiento');
            }
            if (! Schema::hasColumn('institution_settings', 'graduation_next_act_number')) {
                $table->unsignedInteger('graduation_next_act_number')->default(1)->after('graduation_act_prefix');
            }
        });

        DB::table('institution_settings')->whereNull('graduation_current_tomo')->update([
            'graduation_current_tomo' => 'I',
            'graduation_current_folio' => '01',
            'graduation_next_asiento' => 1,
            'graduation_act_prefix' => 'ACTA',
            'graduation_next_act_number' => 1,
        ]);
    }

    public function down(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            foreach ([
                'graduation_next_act_number',
                'graduation_act_prefix',
                'graduation_next_asiento',
                'graduation_current_folio',
                'graduation_current_tomo',
            ] as $col) {
                if (Schema::hasColumn('institution_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
