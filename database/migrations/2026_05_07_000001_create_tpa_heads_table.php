<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tpa_heads', function (Blueprint $table) {
            $table->id();
            $table->string('name');                                                           // Nama Kepala TPA
            $table->string('photo')->nullable();                                              // Foto
            $table->string('whatsapp')->nullable();                                           // No. WA
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();   // Kelompok
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tpa_heads');
    }
};
