<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 8, HU3: configuración del cobro de señas con Mercado Pago.
 *
 * - sena_tipo: "ninguna" (por defecto), "porcentaje" del precio o monto "fijo" (decisión D2).
 * - sena_porcentaje / sena_monto: el valor según el tipo.
 * - sena_minutos_para_pagar: cuánto tiempo queda reservado el horario esperando el pago (D3).
 * - sena_devolucion: si el cliente cancela a tiempo, ¿se devuelve? (D5).
 * - mp_access_token: credencial de la cuenta de Mercado Pago del negocio, guardada cifrada con
 *   APP_KEY (por eso es texto: el valor cifrado es más largo que el original) (D6).
 * - mp_cuenta / mp_cuenta_prueba / mp_verificado_at: lo que respondió Mercado Pago al probar la conexión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->string('sena_tipo', 20)->default('ninguna')->after('lista_de_espera');
            $table->unsignedTinyInteger('sena_porcentaje')->default(30)->after('sena_tipo');
            $table->decimal('sena_monto', 10, 2)->nullable()->after('sena_porcentaje');
            $table->unsignedSmallInteger('sena_minutos_para_pagar')->default(15)->after('sena_monto');
            $table->string('sena_devolucion', 20)->default('a_tiempo')->after('sena_minutos_para_pagar');
            $table->text('mp_access_token')->nullable()->after('sena_devolucion');
            $table->string('mp_cuenta')->nullable()->after('mp_access_token');
            $table->boolean('mp_cuenta_prueba')->default(false)->after('mp_cuenta');
            $table->dateTime('mp_verificado_at')->nullable()->after('mp_cuenta_prueba');
        });
    }

    public function down(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn([
                'sena_tipo', 'sena_porcentaje', 'sena_monto', 'sena_minutos_para_pagar', 'sena_devolucion',
                'mp_access_token', 'mp_cuenta', 'mp_cuenta_prueba', 'mp_verificado_at',
            ]);
        });
    }
};
