<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus aturan "hanya satu tahun ajaran/periode aktif secara global".
 *
 * Sebelumnya dijamin lewat unique index pada kolom active_slot. Sekarang
 * dihapus agar beberapa tahun ajaran / periode boleh berstatus aktif
 * sekaligus. Kolom active_slot dibiarkan ada (tidak dipakai lagi) agar
 * migrasi ini tetap aman di-rollback tanpa kehilangan data lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_years', function (Blueprint $table) {
            $table->dropUnique(['active_slot']);
        });

        Schema::table('academic_periods', function (Blueprint $table) {
            $table->dropUnique(['active_slot']);
        });
    }

    public function down(): void
    {
        Schema::table('academic_periods', function (Blueprint $table) {
            $table->unique('active_slot');
        });

        Schema::table('academic_years', function (Blueprint $table) {
            $table->unique('active_slot');
        });
    }
};
