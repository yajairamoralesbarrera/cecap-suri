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
            if (! Schema::hasColumn('institution_settings', 'late_fee_percent')) {
                $table->decimal('late_fee_percent', 5, 2)
                    ->default(10.00)
                    ->after('scholarship_direction_approval_threshold');
            }
            if (! Schema::hasColumn('institution_settings', 'monthly_due_day')) {
                $table->unsignedSmallInteger('monthly_due_day')
                    ->default(15)
                    ->after('late_fee_percent');
            }
        });

        DB::table('institution_settings')
            ->whereNull('late_fee_percent')
            ->update(['late_fee_percent' => 10.00]);

        DB::table('institution_settings')
            ->whereNull('monthly_due_day')
            ->update(['monthly_due_day' => 15]);

        Schema::table('fee_charges', function (Blueprint $table) {
            if (! Schema::hasColumn('fee_charges', 'late_fee_amount')) {
                $table->decimal('late_fee_amount', 12, 2)
                    ->default(0)
                    ->after('scholarship_discount');
            }
            if (! Schema::hasColumn('fee_charges', 'late_fee_percent_applied')) {
                $table->decimal('late_fee_percent_applied', 5, 2)
                    ->nullable()
                    ->after('late_fee_amount');
            }
            if (! Schema::hasColumn('fee_charges', 'late_fee_applied_at')) {
                $table->timestamp('late_fee_applied_at')
                    ->nullable()
                    ->after('late_fee_percent_applied');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fee_charges', function (Blueprint $table) {
            foreach (['late_fee_applied_at', 'late_fee_percent_applied', 'late_fee_amount'] as $col) {
                if (Schema::hasColumn('fee_charges', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('institution_settings', function (Blueprint $table) {
            foreach (['monthly_due_day', 'late_fee_percent'] as $col) {
                if (Schema::hasColumn('institution_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
