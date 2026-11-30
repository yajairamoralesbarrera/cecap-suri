<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('institution_settings', 'soft_skills_min_attendance_percent')) {
                $table->decimal('soft_skills_min_attendance_percent', 5, 2)->default(80.00)->after('require_financial_solvency_for_graduation');
            }
            if (! Schema::hasColumn('institution_settings', 'director_user_id')) {
                $table->foreignId('director_user_id')->nullable()->after('director_title')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('institution_settings', 'academic_coordinator_user_id')) {
                $table->foreignId('academic_coordinator_user_id')->nullable()->after('director_user_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('institution_settings', 'academic_coordinator_name')) {
                $table->string('academic_coordinator_name', 140)->nullable()->after('academic_coordinator_user_id');
            }
            if (! Schema::hasColumn('institution_settings', 'academic_coordinator_title')) {
                $table->string('academic_coordinator_title', 140)->default('Coordinadora Académica')->after('academic_coordinator_name');
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'coordinator_user_id')) {
                $table->foreignId('coordinator_user_id')->nullable()->after('min_attendance_percent')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('courses', 'coordinator_name')) {
                $table->string('coordinator_name', 140)->nullable()->after('coordinator_user_id');
            }
            if (! Schema::hasColumn('courses', 'coordinator_title')) {
                $table->string('coordinator_title', 140)->nullable()->after('coordinator_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'coordinator_title')) {
                $table->dropColumn('coordinator_title');
            }
            if (Schema::hasColumn('courses', 'coordinator_name')) {
                $table->dropColumn('coordinator_name');
            }
            if (Schema::hasColumn('courses', 'coordinator_user_id')) {
                $table->dropConstrainedForeignId('coordinator_user_id');
            }
        });

        Schema::table('institution_settings', function (Blueprint $table) {
            foreach (['academic_coordinator_title', 'academic_coordinator_name', 'academic_coordinator_user_id', 'director_user_id', 'soft_skills_min_attendance_percent'] as $col) {
                if (Schema::hasColumn('institution_settings', $col)) {
                    if (in_array($col, ['academic_coordinator_user_id', 'director_user_id'], true)) {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });
    }
};
