<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 8, HU1: quién marcó "Atendido" o "No vino" y cuándo.
 * Los estados nuevos (completado y ausente) entran en la columna `estado` que ya existe (texto de 20).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->foreignId('marcado_por')->nullable()->after('reprogramaciones_cliente')
                ->constrained('users')->nullOnDelete();
            $table->dateTime('marcado_at')->nullable()->after('marcado_por');
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('marcado_por');
            $table->dropColumn('marcado_at');
        });
    }
};
