<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 8, HU4: seña de cada turno.
 *
 * - sena_monto: la seña que se pidió al reservar (null = sin seña).
 * - sena_vence_at: hasta cuándo puede pagar; mientras tanto el turno queda "esperando_pago".
 * - sena_pagada_at y mp_pago_id: cuándo y con qué pago de Mercado Pago se pagó.
 * - mp_preferencia_id: el link de pago (preferencia de Checkout Pro) que se creó para el turno.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->decimal('sena_monto', 10, 2)->nullable()->after('marcado_at');
            $table->dateTime('sena_vence_at')->nullable()->after('sena_monto');
            $table->dateTime('sena_pagada_at')->nullable()->after('sena_vence_at');
            $table->string('mp_preferencia_id')->nullable()->after('sena_pagada_at');
            $table->string('mp_pago_id', 40)->nullable()->after('mp_preferencia_id');

            $table->index(['estado', 'sena_vence_at']);
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropIndex(['estado', 'sena_vence_at']);
            $table->dropColumn(['sena_monto', 'sena_vence_at', 'sena_pagada_at', 'mp_preferencia_id', 'mp_pago_id']);
        });
    }
};
