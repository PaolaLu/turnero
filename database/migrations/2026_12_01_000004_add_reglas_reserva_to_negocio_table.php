<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reglas de reserva del negocio (Sprint 3, HU1).
     *
     * Cada una se elige de una lista de opciones en "Mi negocio" (ver App\Models\Negocio).
     * Los valores por defecto son los recomendados y aprobados en el plan del sprint.
     */
    public function up(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            // Cada cuántos minutos se ofrece un horario (9:00, 9:15, 9:30...).
            $table->unsignedSmallInteger('intervalo_minutos')->default(15)->after('logo_path');
            // Horas mínimas entre "ahora" y el turno (0 = sin mínimo).
            $table->unsignedSmallInteger('anticipacion_minima_horas')->default(2)->after('intervalo_minutos');
            // Hasta cuántos días hacia adelante se puede reservar.
            $table->unsignedSmallInteger('dias_maximos')->default(30)->after('anticipacion_minima_horas');
            // Si el cliente puede cancelar solo, y hasta cuántas horas antes del turno.
            $table->boolean('cliente_puede_cancelar')->default(true)->after('dias_maximos');
            $table->unsignedSmallInteger('horas_para_cancelar')->default(24)->after('cliente_puede_cancelar');
            // elegir_o_cualquiera | solo_elegir | solo_cualquiera
            $table->string('eleccion_profesional', 30)->default('elegir_o_cualquiera')->after('horas_para_cancelar');
            // automatica | manual (el admin aprueba cada turno)
            $table->string('confirmacion', 20)->default('automatica')->after('eleccion_profesional');
            // Turnos futuros que puede tener un cliente a la vez (0 = sin límite).
            $table->unsignedSmallInteger('turnos_futuros_maximo')->default(3)->after('confirmacion');
        });
    }

    public function down(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn([
                'intervalo_minutos', 'anticipacion_minima_horas', 'dias_maximos', 'cliente_puede_cancelar',
                'horas_para_cancelar', 'eleccion_profesional', 'confirmacion', 'turnos_futuros_maximo',
            ]);
        });
    }
};
