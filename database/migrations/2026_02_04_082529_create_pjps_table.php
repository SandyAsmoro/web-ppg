<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pjps', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('photo')->nullable();
            // Status PJP
            $table->enum('status', ['PJP Desa', 'PJP Kelompok']);
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('whatsapp')->nullable();
            // Relasi ke lokasi
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pjps');
    }
};
