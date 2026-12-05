<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reprogramación por el cliente (Sprint 5, HU5).
     *
     * - negocio.reprogramaciones_cliente: cuántas veces puede cambiar cada turno (0 = no puede,
     *   255 = sin límite). Por defecto 2.
     * - turnos.reprogramaciones_cliente: cuántas veces ya lo cambió el cliente.
     */
    public function up(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->unsignedTinyInteger('reprogramaciones_cliente')->default(2)->after('avisos_negocio');
        });

        Schema::table('turnos', function (Blueprint $table) {
            $table->unsignedTinyInteger('reprogramaciones_cliente')->default(0)->after('reprogramado_at');
        });
    }

    public function down(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn('reprogramaciones_cliente');
        });

        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn('reprogramaciones_cliente');
        });
    }
};
