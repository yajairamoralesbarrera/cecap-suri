<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diploma_templates', function (Blueprint $table) {
            if (! Schema::hasColumn('diploma_templates', 'course_id')) {
                $table->foreignId('course_id')->nullable()->after('name')->constrained('courses')->nullOnDelete();
            }
            if (! Schema::hasColumn('diploma_templates', 'template_type')) {
                $table->string('template_type', 30)->default('egreso')->after('program_type')->index();
            }
            if (! Schema::hasColumn('diploma_templates', 'background_image_path')) {
                $table->string('background_image_path', 255)->nullable()->after('border_style');
            }
        });

        Schema::table('graduation_records', function (Blueprint $table) {
            if (! Schema::hasColumn('graduation_records', 'is_academic_excellence')) {
                $table->boolean('is_academic_excellence')->default(false)->after('attendance_percent')->index();
            }
            if (! Schema::hasColumn('graduation_records', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('issued_by')->constrained('users')->restrictOnDelete();
            }
            if (! Schema::hasColumn('graduation_records', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (! Schema::hasColumn('graduation_records', 'finalized_by')) {
                $table->foreignId('finalized_by')->nullable()->after('approved_at')->constrained('users')->restrictOnDelete();
            }
            if (! Schema::hasColumn('graduation_records', 'finalized_at')) {
                $table->timestamp('finalized_at')->nullable()->after('finalized_by');
            }

            // Permitir registros en estado 'borrador' antes del envío definitivo del Acta del Curso
            $table->string('tomo', 30)->nullable()->change();
            $table->string('folio', 30)->nullable()->change();
            $table->string('asiento', 30)->nullable()->change();
            $table->string('act_number', 50)->nullable()->change();
            $table->date('graduation_date')->nullable()->change();
        });

        // Consolidar actas divididas previas dentro de una misma cohorte hacia la primera Acta oficial de esa cohorte
        $rows = DB::table('graduation_records as gr')
            ->join('enrollments as e', 'e.id', '=', 'gr.enrollment_id')
            ->where('gr.status', 'emitido')
            ->orderBy('gr.id')
            ->select('gr.id', 'gr.act_number', 'gr.final_grade', 'e.course_edition_id')
            ->get();

        $byEdition = $rows->groupBy('course_edition_id');
        foreach ($byEdition as $editionRows) {
            $canonicalAct = $editionRows->first()?->act_number;
            if ($canonicalAct) {
                $idsToUnify = $editionRows
                    ->filter(fn ($r) => $r->act_number !== $canonicalAct)
                    ->pluck('id')
                    ->all();

                if (! empty($idsToUnify)) {
                    DB::table('graduation_records')
                        ->whereIn('id', $idsToUnify)
                        ->update(['act_number' => $canonicalAct]);
                }
            }

            $maxGrade = $editionRows->max(fn ($r) => (float) $r->final_grade);
            if ($maxGrade !== null) {
                $allIds = $editionRows->pluck('id')->all();
                $topIds = $editionRows
                    ->filter(fn ($r) => abs((float) $r->final_grade - (float) $maxGrade) < 0.005)
                    ->pluck('id')
                    ->all();

                DB::table('graduation_records')->whereIn('id', $allIds)->update(['is_academic_excellence' => false]);
                if (! empty($topIds)) {
                    DB::table('graduation_records')->whereIn('id', $topIds)->update(['is_academic_excellence' => true]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('graduation_records', function (Blueprint $table) {
            foreach (['finalized_at', 'finalized_by', 'approved_at', 'approved_by', 'is_academic_excellence'] as $col) {
                if (Schema::hasColumn('graduation_records', $col)) {
                    if (in_array($col, ['finalized_by', 'approved_by'], true)) {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });

        Schema::table('diploma_templates', function (Blueprint $table) {
            if (Schema::hasColumn('diploma_templates', 'background_image_path')) {
                $table->dropColumn('background_image_path');
            }
            if (Schema::hasColumn('diploma_templates', 'template_type')) {
                $table->dropColumn('template_type');
            }
            if (Schema::hasColumn('diploma_templates', 'course_id')) {
                $table->dropConstrainedForeignId('course_id');
            }
        });
    }
};
