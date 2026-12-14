<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 9, paso 2 (HU2): datos para que el cliente le transfiera la seña al negocio.
 *
 * - transferencia_*: alias, CBU/CVU, titular, banco o billetera e instrucciones libres.
 *   Se muestran al cliente cuando reserva con seña (paso 3). Hace falta alias o CBU/CVU.
 * - sena_horas_para_pagar reemplaza a sena_minutos_para_pagar: con Mercado Pago el pago era
 *   al instante (15 minutos); una transferencia a mano necesita horas (decisión D2: 24 h).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->string('transferencia_alias', 20)->nullable()->after('sena_devolucion');
            $table->string('transferencia_cbu', 22)->nullable()->after('transferencia_alias');
            $table->string('transferencia_titular', 100)->nullable()->after('transferencia_cbu');
            $table->string('transferencia_banco', 60)->nullable()->after('transferencia_titular');
            $table->string('transferencia_instrucciones', 500)->nullable()->after('transferencia_banco');
            $table->unsignedSmallInteger('sena_horas_para_pagar')->default(24)->after('sena_monto');
        });

        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn('sena_minutos_para_pagar');
        });
    }

    public function down(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->unsignedSmallInteger('sena_minutos_para_pagar')->default(15)->after('sena_monto');
        });

        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn([
                'transferencia_alias', 'transferencia_cbu', 'transferencia_titular', 'transferencia_banco',
                'transferencia_instrucciones', 'sena_horas_para_pagar',
            ]);
        });
    }
};
