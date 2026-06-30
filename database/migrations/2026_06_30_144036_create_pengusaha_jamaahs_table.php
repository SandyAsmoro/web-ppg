<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengusaha_jamaahs', function (Blueprint $table) {
            $table->id();

            // ===== PROFIL =====
            $table->string('photo')->nullable();
            $table->string('name');
            $table->text('address'); // Alamat Lengkap (Desa/Kelurahan, Kecamatan)
            $table->string('whatsapp')->nullable();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete(); // Klp & Desa (sambung)

            // ===== PROFIL USAHA =====
            $table->string('business_photo')->nullable(); // Foto Usaha
            $table->string('business_type'); // Jenis Usaha
            $table->string('business_name')->nullable(); // Nama Usaha / Brand
            $table->unsignedSmallInteger('business_founded_year')->nullable(); // Tahun Berdiri Usaha
            $table->enum('business_scale', ['Mikro', 'Kecil', 'Menengah']); // Skala Usaha
            $table->unsignedInteger('employee_count')->nullable(); // Jumlah Karyawan (jika ada)
            $table->decimal('monthly_revenue', 15, 2)->nullable(); // Perkiraan Omzet / Bulan

            $table->timestamps();

            $table->index('name');
            $table->index('business_scale');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengusaha_jamaahs');
    }
};
