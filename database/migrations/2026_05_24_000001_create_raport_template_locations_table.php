<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raport_template_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')
                ->constrained('raport_templates')
                ->cascadeOnDelete();
            $table->foreignId('location_id')
                ->constrained('locations')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['template_id', 'location_id']);
        });
    }
};
