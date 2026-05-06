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
        Schema::create('raport_template_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('raport_templates')->onDelete('cascade');
            $table->enum('section', ['alim-faqih', 'akhlaqul-karimah', 'kemandirian']); // A, B, C
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['template_id', 'section']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raport_template_sections');
    }
};
