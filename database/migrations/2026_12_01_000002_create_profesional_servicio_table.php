<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Qué servicios hace cada profesional (muchos a muchos).
     *
     * Al reservar solo se va a ofrecer un servicio con quienes lo hacen.
     */
    public function up(): void
    {
        Schema::create('profesional_servicio', function (Blueprint $table) {
            $table->foreignId('profesional_id')->constrained('profesionales')->cascadeOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->cascadeOnDelete();
            $table->primary(['profesional_id', 'servicio_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profesional_servicio');
    }
};
