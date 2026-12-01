<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Horario de cada profesional.
     *
     * Por defecto un profesional atiende en el horario del negocio (horario_propio = false).
     * Si el admin le carga un horario propio, se guardan sus franjas, con el mismo formato
     * que horarios_atencion (días 1 = lunes ... 7 = domingo).
     */
    public function up(): void
    {
        Schema::table('profesionales', function (Blueprint $table) {
            $table->boolean('horario_propio')->default(false)->after('activo');
        });

        Schema::create('horarios_profesional', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profesional_id')->constrained('profesionales')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana');
            $table->time('apertura');
            $table->time('cierre');
            $table->timestamps();

            $table->index(['profesional_id', 'dia_semana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horarios_profesional');

        Schema::table('profesionales', function (Blueprint $table) {
            $table->dropColumn('horario_propio');
        });
    }
};
