<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Sprint 6, HU1 (decisión 0022): el logo pasa de storage/app/public (que necesitaba
 * "php artisan storage:link") a la carpeta pública "uploads".
 *
 * Solo copia archivos: si en esta instalación ya había un logo subido (por ejemplo en
 * Laragon), lo copia al lugar nuevo para que se siga viendo. La ruta guardada en la base
 * (ej: logos/abc.png) no cambia. Si no hay logo, no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rutas = DB::table('negocio')->whereNotNull('logo_path')->pluck('logo_path');

        foreach ($rutas as $ruta) {
            $origen = storage_path('app/public/'.$ruta);
            $destino = public_path('uploads/'.$ruta);

            if (File::exists($origen) && ! File::exists($destino)) {
                File::ensureDirectoryExists(dirname($destino));
                File::copy($origen, $destino);
            }
        }
    }

    public function down(): void
    {
        // No se borra nada: el archivo original sigue en storage/app/public.
    }
};
