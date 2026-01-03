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
        Schema::table('generus', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('name'); // Foto
            $table->string('birth_place')->nullable()->after('gender'); // Tempat Lahir
            $table->date('birth_date')->nullable()->after('birth_place'); // Tanggal Lahir
            $table->string('parent_name')->nullable()->after('level'); // Nama Wali
            $table->string('parent_phone')->nullable()->after('parent_name'); // HP Wali
        });
    }

    public function down(): void
    {
        Schema::table('generus', function (Blueprint $table) {
            $table->dropColumn(['photo', 'birth_place', 'birth_date', 'parent_name', 'parent_phone']);
        });
    }
};
