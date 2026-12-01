<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Turnos reservados (Sprint 3, HU2).
     *
     * Se guardan la duración y el precio del servicio al momento de reservar, para que
     * un cambio posterior del servicio no altere turnos ya dados.
     * Los turnos no se borran: se cancelan (queda el historial).
     */
    public function up(): void
    {
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('profesional_id')->constrained('profesionales')->restrictOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->restrictOnDelete();
            // Fecha y hora en la zona horaria de la app (America/Argentina/Buenos_Aires).
            $table->dateTime('inicio');
            $table->dateTime('fin');
            $table->unsignedSmallInteger('duracion_minutos');
            $table->decimal('precio', 10, 2)->nullable();
            // pendiente (espera aprobación del admin) | confirmado | cancelado
            $table->string('estado', 20);
            // cliente | negocio (solo si está cancelado)
            $table->string('cancelado_por', 20)->nullable();
            $table->dateTime('cancelado_at')->nullable();
            $table->timestamps();

            // Para buscar rápido los turnos de un profesional en un rango de fechas.
            $table->index(['profesional_id', 'inicio']);
            $table->index(['cliente_id', 'inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turnos');
    }
};
