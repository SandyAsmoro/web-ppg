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
        Schema::create('raport_templates', function (Blueprint $table) {
            $table->id();
            $table->enum('jenjang', ['CB-PAUD', 'CB-A', 'CB-B', 'CB-C', 'PRA-RMJ', 'RMJ']);
            $table->integer('semester'); // 1-6 sesuai jenjang
            $table->string('tahun_ajaran'); // misal: 2026/2027
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['draft', 'aktif', 'nonaktif'])->default('draft');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // Index untuk query yang sering digunakan
            $table->index(['jenjang', 'semester', 'tahun_ajaran', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raport_templates');
    }
};
