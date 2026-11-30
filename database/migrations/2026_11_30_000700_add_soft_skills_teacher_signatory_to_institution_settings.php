<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('institution_settings', 'soft_skills_teacher_user_id')) {
                $table->foreignId('soft_skills_teacher_user_id')->nullable()->after('academic_coordinator_title')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('institution_settings', 'soft_skills_teacher_name')) {
                $table->string('soft_skills_teacher_name', 140)->nullable()->after('soft_skills_teacher_user_id');
            }
            if (! Schema::hasColumn('institution_settings', 'soft_skills_teacher_title')) {
                $table->string('soft_skills_teacher_title', 140)->default('Profesora de Habilidades Blandas')->after('soft_skills_teacher_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            if (Schema::hasColumn('institution_settings', 'soft_skills_teacher_title')) {
                $table->dropColumn('soft_skills_teacher_title');
            }
            if (Schema::hasColumn('institution_settings', 'soft_skills_teacher_name')) {
                $table->dropColumn('soft_skills_teacher_name');
            }
            if (Schema::hasColumn('institution_settings', 'soft_skills_teacher_user_id')) {
                $table->dropConstrainedForeignId('soft_skills_teacher_user_id');
            }
        });
    }
};
