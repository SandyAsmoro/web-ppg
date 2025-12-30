<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            // Menyimpan nama bidang (contoh: "Kurikulum", "Keputrian", dll)
            $table->string('category');

            // Nama Kegiatan (contoh: "Musyawaroh Pleno", "Cooking Class")
            $table->string('name');

            // Kolom 1-12 pada PDF menunjukkan waktu.
            // Kita simpan sebagai string bebas (contoh: "Rutin", "Bulan 1, 6", "Insidental")
            $table->json('schedule')->nullable();

            // Alokasi Dana (contoh: 5000000). Default 0 jika tidak ada dana.
            $table->unsignedBigInteger('budget')->default(0);

            // Kolom Keterangan pada PDF
            $table->text('description')->nullable();

            // Status program (Opsional: untuk checklist admin)
            $table->enum('status', ['Planned', 'Ongoing', 'Completed'])->default('Planned');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
