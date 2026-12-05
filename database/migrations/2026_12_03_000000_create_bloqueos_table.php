<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bloqueos de agenda (Sprint 5): feriados, cierres del negocio y ausencias de un profesional.
     *
     * - profesional_id vacío = cierra todo el negocio (HU1). Con profesional = ausencia de esa persona (HU2).
     * - Sin horas = días completos, de fecha_desde a fecha_hasta (pueden ser el mismo día).
     * - Con horas = solo esas horas de un único día (fecha_desde = fecha_hasta).
     */
    public function up(): void
    {
        Schema::create('bloqueos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profesional_id')->nullable()->constrained('profesionales')->cascadeOnDelete();
            $table->date('fecha_desde');
            $table->date('fecha_hasta');
            $table->time('hora_desde')->nullable();
            $table->time('hora_hasta')->nullable();
            $table->string('motivo', 100)->nullable();
            $table->timestamps();

            $table->index(['fecha_desde', 'fecha_hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bloqueos');
    }
};
