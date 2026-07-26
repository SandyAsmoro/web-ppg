<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai baru seperti "SMA Kelas 10" / "SMP Kelas 7" (11-12 karakter) tidak muat di
     * kolom caberawit_level varchar(10) yang sekarang ada. Perlu diperlebar dulu sebelum
     * dropdown Jenjang yang baru dipakai untuk menyimpan data, kalau tidak nilainya akan
     * terpotong (mis. "SMA Kelas 10" -> "SMA Kelas ").
     */
    public function up(): void
    {
        Schema::table('generus', function (Blueprint $table) {
            $table->string('caberawit_level', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('generus', function (Blueprint $table) {
            $table->string('caberawit_level', 10)->nullable()->change();
        });
    }
};
