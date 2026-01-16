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
        Schema::table('generus', function (Blueprint $table) {
            // Menambahkan kolom boolean dengan default false (0)
            // 'after' digunakan untuk mengatur posisi kolom (opsional, agar rapi di phpMyAdmin)
            $table->boolean('is_gun')->default(false)->after('level');
            $table->boolean('is_tahfidz')->default(false)->after('is_gun');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('generus', function (Blueprint $table) {
            // Menghapus kolom jika migrasi di-rollback
            $table->dropColumn(['is_gun', 'is_tahfidz']);
        });
    }
};
