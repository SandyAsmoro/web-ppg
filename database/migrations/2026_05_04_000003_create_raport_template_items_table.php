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
        Schema::create('raport_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('raport_template_sections')->onDelete('cascade');
            $table->string('nama_materi');
            $table->enum('tipe_nilai', ['angka', 'huruf']); // angka (0-100) atau huruf (A,B,C,D)
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['section_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raport_template_items');
    }
};
