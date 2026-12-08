<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            if (! Schema::hasColumn('enrollments', 'has_imas_scholarship')) {
                $table->boolean('has_imas_scholarship')->default(false)->after('suggested_scholarship_bracket');
            }
            if (! Schema::hasColumn('enrollments', 'imas_file_number')) {
                $table->string('imas_file_number', 80)->nullable()->after('has_imas_scholarship');
            }
            if (! Schema::hasColumn('enrollments', 'imas_office')) {
                $table->string('imas_office', 120)->nullable()->after('imas_file_number');
            }
            if (! Schema::hasColumn('enrollments', 'imas_notes')) {
                $table->text('imas_notes')->nullable()->after('imas_office');
            }
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            foreach (['has_imas_scholarship', 'imas_file_number', 'imas_office', 'imas_notes'] as $col) {
                if (Schema::hasColumn('enrollments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
