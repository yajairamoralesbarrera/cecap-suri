<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE scholarships ALTER COLUMN approved_by DROP NOT NULL');
            DB::statement('ALTER TABLE scholarships ALTER COLUMN approved_at DROP NOT NULL');
        }
    }

    public function down(): void
    {
        // Mantener nullable para soportar solicitudes pendientes de autorización de Dirección
    }
};
