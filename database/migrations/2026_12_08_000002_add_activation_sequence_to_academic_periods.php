<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda urutan aktivasi periode, independen dari resolusi timestamp.
 *
 * Dengan beberapa periode boleh aktif sekaligus, sistem perlu cara yang
 * PASTI untuk menentukan periode mana yang dipakai untuk raport baru.
 * Mengandalkan updated_at tidak cukup: (1) dua aktivasi di detik yang sama
 * jadi ambigu, dan (2) Eloquent melewati UPDATE sama sekali jika tidak ada
 * kolom yang berubah (mis. mengaktifkan ulang periode yang sudah aktif),
 * sehingga updated_at tidak ikut diperbarui. Kolom ini dinaikkan secara
 * eksplisit setiap kali activatePeriod() dipanggil, apa pun status
 * sebelumnya, sehingga urutannya selalu benar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_periods', function (Blueprint $table) {
            $table->unsignedBigInteger('activation_sequence')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('academic_periods', function (Blueprint $table) {
            $table->dropColumn('activation_sequence');
        });
    }
};
