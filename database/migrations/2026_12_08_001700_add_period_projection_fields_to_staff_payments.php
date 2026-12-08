<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_payments', function (Blueprint $table) {
            $table->date('period_start_date')->nullable()->after('period_label');
            $table->date('period_end_date')->nullable()->after('period_start_date');
            $table->decimal('validated_technical_hours', 8, 2)->default(0)->after('technical_hours');
            $table->decimal('projected_technical_hours', 8, 2)->default(0)->after('validated_technical_hours');
            $table->unsignedInteger('projected_soft_skills_sessions')->default(0)->after('soft_skills_sessions');

            $table->index(['staff_member_id', 'period_start_date', 'period_end_date'], 'staff_payments_period_range_idx');
        });
    }

    public function down(): void
    {
        Schema::table('staff_payments', function (Blueprint $table) {
            $table->dropIndex('staff_payments_period_range_idx');
            $table->dropColumn([
                'projected_soft_skills_sessions',
                'projected_technical_hours',
                'validated_technical_hours',
                'period_end_date',
                'period_start_date',
            ]);
        });
    }
};
