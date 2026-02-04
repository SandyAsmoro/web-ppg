<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('photo')->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('whatsapp')->nullable();

            // --- KOLOM BARU ---
            // Menggunakan ENUM agar datanya konsisten
            $table->enum('status', ['MT', 'MS', 'Guru Bantu'])->default('Guru Bantu');
            // Kelompok asal boleh kosong (nullable) karena hanya untuk MT
            $table->string('origin_group')->nullable();
            // ------------------

            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
