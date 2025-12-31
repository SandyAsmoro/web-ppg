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
        Schema::create('duties', function (Blueprint $table) {
            $table->id();
            $table->string('role'); // Nama Jabatan (Ketua, Sekretaris, dll)
            $table->string('icon')->default('briefcase'); // Ikon (user-group, document, dll)
            $table->text('description')->nullable(); // Deskripsi singkat
            $table->json('tasks')->nullable(); // Daftar tugas (Array of Strings)
            $table->integer('order')->default(0); // Untuk urutan tampilan
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('duties');
    }
};
