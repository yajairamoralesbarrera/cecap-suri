<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            if (! Schema::hasColumn('enrollments', 'annulment_reason')) {
                $table->text('annulment_reason')->nullable()->after('dropped_out_by');
            }
            if (! Schema::hasColumn('enrollments', 'annulled_at')) {
                $table->timestamp('annulled_at')->nullable()->after('annulment_reason');
            }
            if (! Schema::hasColumn('enrollments', 'annulled_by')) {
                $table->foreignId('annulled_by')->nullable()->after('annulled_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            if (Schema::hasColumn('enrollments', 'annulled_by')) {
                $table->dropConstrainedForeignId('annulled_by');
            }
            foreach (['annulled_at', 'annulment_reason'] as $col) {
                if (Schema::hasColumn('enrollments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
