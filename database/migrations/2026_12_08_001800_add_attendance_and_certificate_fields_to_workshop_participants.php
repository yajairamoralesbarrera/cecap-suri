<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workshop_participants', function (Blueprint $table) {
            $table->string('attendance_status', 20)->default('inscrita')->after('attended');
            $table->timestamp('attendance_marked_at')->nullable()->after('attendance_status');
            $table->foreignId('attendance_marked_by')->nullable()->after('attendance_marked_at')->constrained('users')->nullOnDelete();
            $table->string('certificate_code', 40)->nullable()->unique()->after('attendance_marked_by');
            $table->timestamp('certificate_issued_at')->nullable()->after('certificate_code');
            $table->foreignId('certificate_issued_by')->nullable()->after('certificate_issued_at')->constrained('users')->nullOnDelete();

            $table->index(['workshop_id', 'attendance_status'], 'workshop_participants_status_idx');
        });

        // Sincronizar registros existentes previos a esta migración
        DB::table('workshop_participants')
            ->where('attended', true)
            ->update(['attendance_status' => 'asistio']);

        DB::table('workshop_participants')
            ->where('attended', false)
            ->update(['attendance_status' => 'inscrita']);
    }

    public function down(): void
    {
        Schema::table('workshop_participants', function (Blueprint $table) {
            $table->dropIndex('workshop_participants_status_idx');
            $table->dropForeign(['attendance_marked_by']);
            $table->dropForeign(['certificate_issued_by']);
            $table->dropUnique(['certificate_code']);
            $table->dropColumn([
                'attendance_status',
                'attendance_marked_at',
                'attendance_marked_by',
                'certificate_code',
                'certificate_issued_at',
                'certificate_issued_by',
            ]);
        });
    }
};
