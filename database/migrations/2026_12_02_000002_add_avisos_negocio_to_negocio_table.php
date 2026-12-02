<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A quién del negocio se le avisa por email de turnos nuevos y cancelaciones (Sprint 4, HU5).
     * nadie | admin | profesional | ambos
     */
    public function up(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->string('avisos_negocio', 20)->default('ambos')->after('horas_recordatorio');
        });
    }

    public function down(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn('avisos_negocio');
        });
    }
};
