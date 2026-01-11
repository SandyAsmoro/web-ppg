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
            // Add Mahasiswa fields
            $table->string('university')->nullable()->after('level');
            $table->string('major')->nullable()->after('university');
            $table->string('semester')->nullable()->after('major');
            $table->string('origin_group')->nullable()->after('parent_phone');
            $table->longText('current_address')->nullable()->after('origin_group');
            $table->enum('living_with', ['Ortu', 'Kost'])->nullable()->after('current_address');
            $table->string('boarding_owner_whatsapp')->nullable()->after('living_with');
        });

        // Update enum level to include Mahasiswa
        Schema::table('generus', function (Blueprint $table) {
            $table->dropColumn('level');
        });

        Schema::table('generus', function (Blueprint $table) {
            $table->enum('level', ['Caberawit', 'Pra-Remaja', 'Remaja', 'Pra-Nikah', 'Mahasiswa'])->after('gender');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('generus', function (Blueprint $table) {
            $table->dropColumn([
                'university', 'major', 'semester', 'origin_group',
                'current_address', 'living_with', 'boarding_owner_whatsapp'
            ]);
        });

        // Revert level enum
        Schema::table('generus', function (Blueprint $table) {
            $table->dropColumn('level');
        });

        Schema::table('generus', function (Blueprint $table) {
            $table->enum('level', ['Caberawit', 'Pra-Remaja', 'Remaja', 'Pra-Nikah'])->after('gender');
        });
    }
};
