<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('muslimun_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('muslimun_form_id')->constrained()->onDelete('cascade');
            $table->string('question_text');
            $table->string('question_type'); // text, textarea, radio, checkbox
            $table->json('options')->nullable(); // Untuk menyimpan pilihan ganda
            $table->integer('order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('muslimun_questions');
    }
};
