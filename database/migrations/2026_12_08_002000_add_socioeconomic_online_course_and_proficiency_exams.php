<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('is_public_enrollment_open')->default(true)->after('is_active');
            $table->boolean('requires_english_validation')->default(false)->after('is_public_enrollment_open');
            $table->boolean('requires_computing_validation')->default(false)->after('requires_english_validation');
        });

        Schema::table('institution_settings', function (Blueprint $table) {
            $table->json('socioeconomic_scholarship_brackets')->nullable()->after('scholarship_direction_approval_threshold');
            $table->decimal('english_proficiency_exam_fee', 12, 2)->default(15000.00)->after('socioeconomic_scholarship_brackets');
            $table->decimal('computing_proficiency_exam_fee', 12, 2)->default(15000.00)->after('english_proficiency_exam_fee');
        });

        // Inicializar tabla socioeconómica por defecto en registro existente de institution_settings si existe
        $defaultBrackets = json_encode([
            ['label' => 'Vulnerabilidad Alta', 'min_net_income' => 0, 'max_net_income' => 100000, 'scholarship_percent' => 75],
            ['label' => 'Vulnerabilidad Media', 'min_net_income' => 100000.01, 'max_net_income' => 200000, 'scholarship_percent' => 50],
            ['label' => 'Apoyo Parcial', 'min_net_income' => 200000.01, 'max_net_income' => 300000, 'scholarship_percent' => 25],
            ['label' => 'Sin Beca Socioeconómica', 'min_net_income' => 300000.01, 'max_net_income' => null, 'scholarship_percent' => 0],
        ], JSON_UNESCAPED_UNICODE);

        DB::table('institution_settings')
            ->whereNull('socioeconomic_scholarship_brackets')
            ->update(['socioeconomic_scholarship_brackets' => $defaultBrackets]);

        Schema::create('proficiency_exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('subject_type', 20); // ingles | computacion
            $table->date('exam_date');
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('teacher_name', 140)->nullable();
            $table->string('location', 160)->nullable();
            $table->decimal('fee_amount', 12, 2)->nullable();
            $table->unsignedInteger('max_capacity')->default(30);
            $table->string('notes', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['subject_type', 'exam_date', 'is_active'], 'prof_exam_subject_date_idx');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->boolean('requests_scholarship')->default(false)->after('notes');
            $table->decimal('socioeconomic_monthly_income', 12, 2)->nullable()->after('requests_scholarship');
            $table->decimal('socioeconomic_monthly_expenses', 12, 2)->nullable()->after('socioeconomic_monthly_income');
            $table->decimal('socioeconomic_net_income', 12, 2)->nullable()->after('socioeconomic_monthly_expenses');
            $table->unsignedSmallInteger('socioeconomic_household_size')->nullable()->after('socioeconomic_net_income');
            $table->text('socioeconomic_notes')->nullable()->after('socioeconomic_household_size');
            $table->decimal('suggested_scholarship_percent', 5, 2)->nullable()->after('socioeconomic_notes');
            $table->string('suggested_scholarship_bracket', 120)->nullable()->after('suggested_scholarship_percent');

            $table->boolean('wants_english_exam')->default(false)->after('suggested_scholarship_bracket');
            $table->foreignId('english_exam_session_id')->nullable()->after('wants_english_exam')->constrained('proficiency_exam_sessions')->nullOnDelete();
            $table->decimal('english_exam_fee_snapshot', 12, 2)->nullable()->after('english_exam_session_id');

            $table->boolean('wants_computing_exam')->default(false)->after('english_exam_fee_snapshot');
            $table->foreignId('computing_exam_session_id')->nullable()->after('wants_computing_exam')->constrained('proficiency_exam_sessions')->nullOnDelete();
            $table->decimal('computing_exam_fee_snapshot', 12, 2)->nullable()->after('computing_exam_session_id');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('computing_exam_session_id');
            $table->dropConstrainedForeignId('english_exam_session_id');
            $table->dropColumn([
                'requests_scholarship',
                'socioeconomic_monthly_income',
                'socioeconomic_monthly_expenses',
                'socioeconomic_net_income',
                'socioeconomic_household_size',
                'socioeconomic_notes',
                'suggested_scholarship_percent',
                'suggested_scholarship_bracket',
                'wants_english_exam',
                'english_exam_fee_snapshot',
                'wants_computing_exam',
                'computing_exam_fee_snapshot',
            ]);
        });

        Schema::dropIfExists('proficiency_exam_sessions');

        Schema::table('institution_settings', function (Blueprint $table) {
            $table->dropColumn([
                'socioeconomic_scholarship_brackets',
                'english_proficiency_exam_fee',
                'computing_proficiency_exam_fee',
            ]);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn([
                'is_public_enrollment_open',
                'requires_english_validation',
                'requires_computing_validation',
            ]);
        });
    }
};
