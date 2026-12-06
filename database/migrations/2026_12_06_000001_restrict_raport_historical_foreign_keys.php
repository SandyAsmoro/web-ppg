<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Melindungi raport historis di level database.
 *
 * Sebelumnya raport_entries.template_id dan raport_entry_values.template_item_id
 * ON DELETE CASCADE: menghapus template/section/item ikut MENGHAPUS raport dan
 * nilainya secara diam-diam. Diubah menjadi RESTRICT — penghapusan induk yang
 * masih dirujuk raport ditolak oleh database. Tidak ada data yang diubah.
 *
 * Penghapusan template yang belum dipakai tetap berjalan (cascade ke
 * section → item hanya terjadi jika tidak ada raport yang merujuk).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raport_entries', function (Blueprint $table) {
            $table->dropForeign(['template_id']);
            $table->foreign('template_id')->references('id')->on('raport_templates')->restrictOnDelete();
        });

        Schema::table('raport_entry_values', function (Blueprint $table) {
            $table->dropForeign(['template_item_id']);
            $table->foreign('template_item_id')->references('id')->on('raport_template_items')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('raport_entry_values', function (Blueprint $table) {
            $table->dropForeign(['template_item_id']);
            $table->foreign('template_item_id')->references('id')->on('raport_template_items')->cascadeOnDelete();
        });

        Schema::table('raport_entries', function (Blueprint $table) {
            $table->dropForeign(['template_id']);
            $table->foreign('template_id')->references('id')->on('raport_templates')->cascadeOnDelete();
        });
    }
};
