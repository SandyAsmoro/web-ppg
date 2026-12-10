<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kalender akademik E-Raport: tahun ajaran dan dua periode akademik per tahun.
 *
 * "Hanya satu yang aktif" dijamin database lewat kolom active_slot:
 * bernilai 1 jika status = 'active', NULL jika tidak (NULL boleh banyak,
 * 1 hanya boleh satu karena unique). Diisi otomatis oleh model.
 * Jaminan ini berlaku di MySQL maupun SQLite tanpa partial index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();            // contoh 2026/2027
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 10)->default('draft');   // draft | active | closed
            $table->unsignedTinyInteger('active_slot')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('academic_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');          // 1 | 2 (periode akademik, BUKAN semester materi)
            $table->string('name', 20);                       // Semester 1 | Semester 2
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 10)->default('draft');   // draft | active | closed
            $table->unsignedTinyInteger('active_slot')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'semester']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_periods');
        Schema::dropIfExists('academic_years');
    }
};
