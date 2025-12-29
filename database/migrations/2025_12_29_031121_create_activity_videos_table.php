<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_videos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('url'); // Menyimpan URL Embed atau URL asli
            $table->date('date'); // Tanggal kegiatan
            $table->string('category'); // Kategori (Pengajian, Outbound, dll)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_videos');
    }
};
