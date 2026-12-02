<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Recordatorio por email antes del turno (Sprint 4, HU4).
     */
    public function up(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            // Horas antes del turno en que se manda el recordatorio (0 = no mandar).
            $table->unsignedSmallInteger('horas_recordatorio')->default(24)->after('turnos_futuros_maximo');
        });

        Schema::table('turnos', function (Blueprint $table) {
            // Cuándo se mandó el recordatorio: así sale uno solo por turno.
            $table->timestamp('recordatorio_enviado_at')->nullable()->after('cancelado_at');
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn('recordatorio_enviado_at');
        });

        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn('horas_recordatorio');
        });
    }
};
