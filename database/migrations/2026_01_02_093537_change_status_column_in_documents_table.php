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
        Schema::table('documents', function (Blueprint $table) {
            // Hapus kolom lama
            $table->dropColumn('is_published');
            // Tambah kolom baru dengan default 'new'
            $table->enum('status', ['new', 'pending', 'published'])->default('new');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('status');
            $table->boolean('is_published')->default(false);
        });
    }
};
