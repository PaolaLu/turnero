<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 8, HU2: lista de espera.
 *
 * - esperas: cada anotación de un cliente para un servicio y un día, con un profesional
 *   o con cualquiera (profesional_id null). avisado_at: último email de "se liberó un lugar".
 * - negocio.lista_de_espera: regla para activarla o desactivarla (activada por defecto).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('esperas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->cascadeOnDelete();
            $table->foreignId('profesional_id')->nullable()->constrained('profesionales')->cascadeOnDelete();
            $table->date('fecha');
            $table->dateTime('avisado_at')->nullable();
            $table->timestamps();

            $table->index(['fecha', 'servicio_id']);
        });

        Schema::table('negocio', function (Blueprint $table) {
            $table->boolean('lista_de_espera')->default(true)->after('reprogramaciones_cliente');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('esperas');

        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn('lista_de_espera');
        });
    }
};
