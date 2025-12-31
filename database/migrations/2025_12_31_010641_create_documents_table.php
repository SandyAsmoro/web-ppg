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
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category'); // Administrasi, Panduan, dll
            $table->string('file_path'); // Path penyimpanan di storage
            $table->string('file_type'); // pdf, docx, xlsx
            $table->string('file_size'); // 2 MB, 500 KB (Simpan string terformat)
            $table->boolean('is_published')->default(false); // Default false (Draft)
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Uploader
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
