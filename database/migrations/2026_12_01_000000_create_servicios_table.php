<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Servicios que ofrece el negocio (ej: "Corte de pelo", 30 min, $ 8.000).
     *
     * No se borran: se desactivan con "activo", así los turnos que los usen no quedan huérfanos.
     */
    public function up(): void
    {
        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->unsignedSmallInteger('duracion_minutos'); // de 5 en 5, entre 5 y 480
            $table->decimal('precio', 10, 2)->nullable(); // opcional y solo informativo (no hay cobro online)
            $table->boolean('activo')->default(true);
            $table->unsignedInteger('orden')->default(0)->index(); // orden en que se muestran
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicios');
    }
};
