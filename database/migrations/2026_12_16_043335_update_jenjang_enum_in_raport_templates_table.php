<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('raport_templates', function (Blueprint $table) {
            $table->string('jenjang', 50)->change();
        });
    }

    public function down(): void
    {
        // Biarkan tetap string agar data jenjang baru tidak terpotong saat rollback
    }
};
