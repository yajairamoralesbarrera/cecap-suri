<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_receipts', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_receipts', 'import_source')) {
                $table->string('import_source', 30)->nullable()->after('reference_number')->index();
            }
            if (! Schema::hasColumn('payment_receipts', 'external_reference')) {
                $table->string('external_reference', 120)->nullable()->after('import_source')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_receipts', function (Blueprint $table) {
            if (Schema::hasColumn('payment_receipts', 'external_reference')) {
                $table->dropColumn('external_reference');
            }
            if (Schema::hasColumn('payment_receipts', 'import_source')) {
                $table->dropColumn('import_source');
            }
        });
    }
};
