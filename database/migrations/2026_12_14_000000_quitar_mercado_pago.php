<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 9, paso 1 (HU1): se quita Mercado Pago (decisiones D1 y D8, ver docs/decisiones).
 *
 * - Se borran las columnas mp_* del negocio (Access Token, cuenta, clave del webhook) y de los
 *   turnos (preferencia, pago y devolución). Los datos que había eran de prueba.
 * - Las columnas de la seña (sena_*) se quedan: la seña sigue existiendo, pero se cobra a mano.
 * - La seña queda apagada ("Sin seña") hasta que el negocio cargue sus datos para transferir.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('negocio')->update(['sena_tipo' => 'ninguna']);

        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn(['mp_access_token', 'mp_cuenta', 'mp_cuenta_prueba', 'mp_verificado_at', 'mp_webhook_secret']);
        });

        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn(['mp_preferencia_id', 'mp_pago_id', 'mp_devolucion_id']);
        });
    }

    /** Vuelve a crear las columnas vacías (los datos borrados no se recuperan). */
    public function down(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->text('mp_access_token')->nullable()->after('sena_devolucion');
            $table->string('mp_cuenta')->nullable()->after('mp_access_token');
            $table->boolean('mp_cuenta_prueba')->default(false)->after('mp_cuenta');
            $table->dateTime('mp_verificado_at')->nullable()->after('mp_cuenta_prueba');
            $table->text('mp_webhook_secret')->nullable()->after('mp_verificado_at');
        });

        Schema::table('turnos', function (Blueprint $table) {
            $table->string('mp_preferencia_id')->nullable()->after('sena_pagada_at');
            $table->string('mp_pago_id', 40)->nullable()->after('mp_preferencia_id');
            $table->string('mp_devolucion_id', 40)->nullable()->after('sena_devuelta_at');
        });
    }
};
