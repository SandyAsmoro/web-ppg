<?php
// =====================================================================
// FILE: database/migrations/xxxx_add_joined_tpa_at_to_generus_table.php
// Jalankan: php artisan migrate
// =====================================================================

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('generus', function (Blueprint $table) {
            // Tanggal masuk TPA — diisi manual oleh pjp-wilayah & super-admin
            $table->date('joined_tpa_at')->nullable()->after('location_id');
        });
    }

    public function down(): void
    {
        Schema::table('generus', function (Blueprint $table) {
            $table->dropColumn('joined_tpa_at');
        });
    }
};
