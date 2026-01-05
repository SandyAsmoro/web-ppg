<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Untuk Admin Bidang (No 3-12)
            // Menyimpan nama kategori (misal: "Kurikulum", "Sarana Prasarana")
            $table->string('scope_bidang')->nullable()->after('email');

            // Untuk PJP (No 14-15)
            // Relasi ke tabel locations
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete()->after('scope_bidang');

            // Penanda level PJP (Desa atau Kelompok)
            $table->enum('pjp_level', ['desa', 'kelompok'])->nullable()->after('location_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
