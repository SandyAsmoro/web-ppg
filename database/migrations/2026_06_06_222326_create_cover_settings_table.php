<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel cover_settings menyimpan pengaturan cover raport
     * per kelompok (location_id level kelompok milik pjp-wilayah).
     *
     * Satu lokasi = satu baris (unik per location_id).
     * Kolom logo_path berisi path relatif di storage/app/public/cover-logos/
     * atau null jika memakai logo default sistem.
     */
    public function up(): void
    {
        Schema::create('cover_settings', function (Blueprint $table) {
            $table->id();

            // FK ke tabel locations (kelompok milik pjp-wilayah)
            $table->foreignId('location_id')
                  ->unique()           // satu lokasi hanya boleh punya satu setting
                  ->constrained('locations')
                  ->cascadeOnDelete();

            // Logo instansi — null = pakai logo default sistem
            $table->string('logo_path')->nullable();

            // Nama instansi — null = pakai nama dari lokasi ('TPA ' + location.name)
            $table->string('nama_instansi')->nullable();

            // Alamat instansi — null = pakai alamat dari lokasi
            $table->text('alamat_instansi')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cover_settings');
    }
};