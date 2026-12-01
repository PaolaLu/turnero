<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perfil de quien atiende turnos.
     *
     * Siempre está vinculado a un usuario: uno con rol "profesional" o el propio admin
     * ("Yo también atiendo"). El nombre y el email salen del usuario.
     * No se borran: se desactivan, para no dejar turnos huérfanos.
     */
    public function up(): void
    {
        Schema::create('profesionales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('descripcion', 100)->nullable(); // ej: "Colorista"
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profesionales');
    }
};
