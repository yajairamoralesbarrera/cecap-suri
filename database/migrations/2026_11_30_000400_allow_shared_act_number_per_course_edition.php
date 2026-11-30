<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE graduation_records DROP CONSTRAINT IF EXISTS graduation_records_act_number_unique');
        } else {
            Schema::table('graduation_records', function (Blueprint $table) {
                $table->dropUnique('graduation_records_act_number_unique');
            });
        }

        Schema::table('graduation_records', function (Blueprint $table) {
            $table->index('act_number', 'graduation_records_act_number_idx');
        });
    }

    public function down(): void
    {
        Schema::table('graduation_records', function (Blueprint $table) {
            $table->dropIndex('graduation_records_act_number_idx');
        });
    }
};
