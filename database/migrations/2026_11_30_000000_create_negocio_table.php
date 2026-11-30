<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Datos del negocio y sus horarios de atención.
     *
     * Cada instalación es de un solo negocio (single-tenant), por eso la tabla
     * "negocio" tiene una única fila.
     */
    public function up(): void
    {
        Schema::create('negocio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('descripcion', 255)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->string('logo_path')->nullable(); // ruta dentro del disco "public"
            $table->timestamps();
        });

        // Franjas de atención. Un día puede tener varias (ej: 09:00-13:00 y 16:00-20:00).
        // Un día sin franjas está cerrado. Días: 1 = lunes ... 7 = domingo (ISO-8601).
        // No se carga ningún horario inicial: cada negocio define el suyo en "Mi negocio".
        Schema::create('horarios_atencion', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('dia_semana')->index();
            $table->time('apertura');
            $table->time('cierre');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horarios_atencion');
        Schema::dropIfExists('negocio');
    }
};
