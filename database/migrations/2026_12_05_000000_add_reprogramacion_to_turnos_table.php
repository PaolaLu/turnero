<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reprogramar un turno (Sprint 5, HU4): se cambia el mismo turno y se guarda de dónde venía.
     *
     * - inicio_anterior: día y hora que tenía antes del último cambio (para el email y la Agenda).
     * - reprogramado_por: "negocio" o "cliente" (mismos valores que cancelado_por).
     * - reprogramado_at: cuándo se cambió.
     */
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dateTime('inicio_anterior')->nullable()->after('fin');
            $table->string('reprogramado_por', 20)->nullable()->after('inicio_anterior');
            $table->timestamp('reprogramado_at')->nullable()->after('reprogramado_por');
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn(['inicio_anterior', 'reprogramado_por', 'reprogramado_at']);
        });
    }
};
