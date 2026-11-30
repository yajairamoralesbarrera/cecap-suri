<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('institution_settings', 'scholarship_direction_approval_threshold')) {
            Schema::table('institution_settings', function (Blueprint $table) {
                $table->decimal('scholarship_direction_approval_threshold', 5, 2)
                    ->default(80.00)
                    ->after('require_financial_solvency_for_graduation');
            });

            DB::table('institution_settings')
                ->whereNull('scholarship_direction_approval_threshold')
                ->update(['scholarship_direction_approval_threshold' => 80.00]);
        }

        Schema::table('scholarships', function (Blueprint $table) {
            if (! Schema::hasColumn('scholarships', 'requested_by')) {
                $table->foreignId('requested_by')
                    ->nullable()
                    ->after('status')
                    ->constrained('users')
                    ->restrictOnDelete();
            }
            if (! Schema::hasColumn('scholarships', 'requested_at')) {
                $table->timestamp('requested_at')->nullable()->after('requested_by');
            }
            if (! Schema::hasColumn('scholarships', 'rejection_reason')) {
                $table->string('rejection_reason', 500)->nullable()->after('approved_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            if (Schema::hasColumn('scholarships', 'rejection_reason')) {
                $table->dropColumn('rejection_reason');
            }
            if (Schema::hasColumn('scholarships', 'requested_at')) {
                $table->dropColumn('requested_at');
            }
            if (Schema::hasColumn('scholarships', 'requested_by')) {
                $table->dropConstrainedForeignId('requested_by');
            }
        });

        if (Schema::hasColumn('institution_settings', 'scholarship_direction_approval_threshold')) {
            Schema::table('institution_settings', function (Blueprint $table) {
                $table->dropColumn('scholarship_direction_approval_threshold');
            });
        }
    }
};
