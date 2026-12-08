<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edition_schedules', function (Blueprint $table) {
            $table->boolean('is_makeup')->default(false)->after('is_active');
            $table->date('replaces_date')->nullable()->after('is_makeup');
            $table->string('makeup_reason', 255)->nullable()->after('replaces_date');
            $table->foreignId('created_by')->nullable()->after('makeup_reason')->constrained('users')->nullOnDelete();

            $table->index(['course_edition_id', 'is_makeup', 'is_active'], 'edition_schedules_makeup_idx');
        });
    }

    public function down(): void
    {
        Schema::table('edition_schedules', function (Blueprint $table) {
            $table->dropIndex('edition_schedules_makeup_idx');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['makeup_reason', 'replaces_date', 'is_makeup']);
        });
    }
};
