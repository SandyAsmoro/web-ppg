<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aghnia_mudas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('photo')->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('business_type')->nullable(); // Jenis Usaha
            $table->decimal('monthly_turnover', 15, 2)->default(0); // Omset (Decimal agar aman)

            // Relasi ke Lokasi
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aghnia_mudas');
    }
};
