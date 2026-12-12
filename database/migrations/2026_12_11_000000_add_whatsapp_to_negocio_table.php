<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 7, HU3: número de WhatsApp del negocio, aparte del teléfono (decisión D6).
 * Se guarda como lo escribe el admin; el link wa.me se arma con App\Support\WhatsApp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->string('whatsapp', 20)->nullable()->after('telefono');
        });
    }

    public function down(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn('whatsapp');
        });
    }
};
