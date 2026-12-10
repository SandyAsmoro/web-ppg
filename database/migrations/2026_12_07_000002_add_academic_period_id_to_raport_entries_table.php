<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menautkan raport ke periode akademik.
 *
 * Sengaja NULLABLE: raport lama dipetakan lewat `php artisan raport:map-periods`
 * setelah hasilnya diverifikasi. NOT NULL baru boleh ditambahkan ketika seluruh
 * data sudah terpetakan. RESTRICT: periode yang dirujuk raport tidak dapat
 * dihapus (data historis tidak boleh hilang). Kolom legacy
 * raport_templates.tahun_ajaran / semester tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raport_entries', function (Blueprint $table) {
            $table->foreignId('academic_period_id')
                ->nullable()
                ->after('template_id')
                ->constrained('academic_periods')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('raport_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_period_id');
        });
    }
};
