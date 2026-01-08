<?php

// database/migrations/xxxx_xx_xx_create_muslimun_responses_tables.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Header Pengisian (Satu User mengisi Satu Form)
        Schema::create('muslimun_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('muslimun_form_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        // Detail Jawaban Per Pertanyaan
        Schema::create('muslimun_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('muslimun_response_id')->constrained('muslimun_responses')->cascadeOnDelete();
            $table->foreignId('muslimun_question_id')->constrained()->cascadeOnDelete();
            $table->text('answer_value')->nullable(); // Menyimpan jawaban (text atau pilihan)
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('muslimun_answers');
        Schema::dropIfExists('muslimun_responses');
    }
};
