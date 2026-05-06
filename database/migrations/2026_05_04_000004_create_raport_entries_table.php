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
        Schema::create('raport_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('raport_templates')->onDelete('cascade');
            $table->foreignId('generus_id')->constrained('generuses')->onDelete('cascade');
            $table->foreignId('location_id')->constrained('locations')->onDelete('cascade'); // Kelompok
            $table->enum('status', ['belum-diisi', 'sedang-diisi', 'selesai'])->default('belum-diisi');

            // Data tanda tangan
            $table->string('tempat_tanda_tangan')->nullable();
            $table->date('tanggal_tanda_tangan')->nullable();
            $table->string('nama_guru_kelas')->nullable();
            $table->string('nama_kepala_tpa')->nullable();
            $table->string('nama_orang_tua_wali')->nullable();

            // Catatan guru
            $table->longText('catatan_guru')->nullable();

            $table->foreignId('pjp_id')->constrained('users')->onDelete('cascade'); // PJP yang mengisi
            $table->timestamps();

            $table->index(['template_id', 'generus_id', 'location_id']);
            $table->unique(['template_id', 'generus_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raport_entries');
    }
};
