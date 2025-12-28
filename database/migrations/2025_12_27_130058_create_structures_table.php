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
        Schema::create('structures', function (Blueprint $table) {
            $table->id();

            // Data Pribadi
            $table->string('name'); // Nama Lengkap
            $table->string('whatsapp')->nullable(); // No WA (Boleh kosong jika tidak ada)

            // Data Jabatan
            $table->string('category'); // Kategori (Misal: Pembina, Pengurus Harian, Seksi...)
            $table->string('group'); // Kelompok/Asal (Misal: Banyakan, Pulosari...)
            $table->string('role'); // Jabatan Spesifik (Misal: Ketua, Anggota, Koordinator)

            // File
            $table->string('photo')->nullable(); // Path foto (Boleh kosong)

            $table->timestamps(); // created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('structures');
    }
};
