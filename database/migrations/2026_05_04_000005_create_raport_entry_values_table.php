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
        Schema::create('raport_entry_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('raport_entries')->onDelete('cascade');
            $table->foreignId('template_item_id')->constrained('raport_template_items')->onDelete('cascade');

            // Nilai (angka 0-100 atau huruf A,B,C,D)
            $table->string('nilai')->nullable();

            // Capaian target (deskripsi hasil)
            $table->longText('capaian_target')->nullable();

            $table->timestamps();

            $table->unique(['entry_id', 'template_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raport_entry_values');
    }
};
