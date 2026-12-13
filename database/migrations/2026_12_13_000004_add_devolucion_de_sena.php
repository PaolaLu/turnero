<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 8, HU5: confirmación automática (webhook) y devolución de la seña.
 *
 * - turnos.sena_devuelta_at / mp_devolucion_id: cuándo y con qué devolución de Mercado Pago se devolvió.
 * - negocio.mp_webhook_secret: "clave secreta" de las notificaciones de Mercado Pago (opcional,
 *   cifrada). Si está cargada, se verifica la firma de cada aviso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dateTime('sena_devuelta_at')->nullable()->after('mp_pago_id');
            $table->string('mp_devolucion_id', 40)->nullable()->after('sena_devuelta_at');
        });

        Schema::table('negocio', function (Blueprint $table) {
            $table->text('mp_webhook_secret')->nullable()->after('mp_verificado_at');
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn(['sena_devuelta_at', 'mp_devolucion_id']);
        });

        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn('mp_webhook_secret');
        });
    }
};
