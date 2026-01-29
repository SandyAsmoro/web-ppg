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
        Schema::table('generus', function (Blueprint $table) {
            // Menambahkan kolom baru setelah kolom 'level'
            $table->string('caberawit_level', 10)->nullable()->after('level');
        });
    }

    public function down()
    {
        Schema::table('generus', function (Blueprint $table) {
            // Menghapus kolom jika di-rollback
            $table->dropColumn('caberawit_level');
        });
    }
};
