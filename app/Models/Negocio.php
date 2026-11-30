<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Datos del negocio dueño de esta instalación (nombre, contacto y logo).
 *
 * Hay una sola fila. Usar siempre Negocio::actual() para leerla.
 */
class Negocio extends Model
{
    protected $table = 'negocio';

    protected $fillable = ['nombre', 'descripcion', 'telefono', 'email', 'direccion'];

    /**
     * Devuelve el negocio configurado. Si todavía no se cargó, devuelve uno
     * sin guardar con el nombre de APP_NAME, para que el sitio funcione igual.
     *
     * once() hace la consulta una sola vez por pedido.
     */
    public static function actual(): self
    {
        return once(function () {
            try {
                return static::query()->first() ?? static::porDefecto();
            } catch (QueryException) {
                // Base sin migrar o caída: el sitio (y las páginas de error) siguen mostrándose.
                return static::porDefecto();
            }
        });
    }

    private static function porDefecto(): self
    {
        return new static(['nombre' => config('app.name')]);
    }

    /**
     * URL pública del logo (relativa, ej: /storage/logos/abc.png), o null si no hay logo.
     *
     * Es relativa a propósito: así funciona igual con http o https y aunque
     * APP_URL no coincida exactamente con la dirección real del sitio.
     * Requiere el enlace public/storage (php artisan storage:link).
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path ? '/storage/'.ltrim($this->logo_path, '/') : null;
    }
}
