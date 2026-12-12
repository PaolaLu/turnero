<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 7, HU1: imagen del negocio.
 * - color: clave de App\Support\ColoresDeMarca (indigo, azul, verde...).
 * - portada_path: foto de portada para la vidriera, en el disco "uploads" (como el logo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->string('color', 20)->default('indigo')->after('logo_path');
            $table->string('portada_path')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('negocio', function (Blueprint $table) {
            $table->dropColumn(['color', 'portada_path']);
        });
    }
};
