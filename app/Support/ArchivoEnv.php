<?php

namespace App\Support;

use RuntimeException;

/**
 * Lee y cambia valores del archivo .env (Sprint 6, HU2: instalador web).
 *
 * Cambia solo las claves pedidas y deja el resto del archivo (comentarios incluidos)
 * como estaba. Si una clave no existe, la agrega al final.
 */
class ArchivoEnv
{
    public function __construct(private string $ruta) {}

    public function ruta(): string
    {
        return $this->ruta;
    }

    public function existe(): bool
    {
        return is_file($this->ruta);
    }

    public function sePuedeEscribir(): bool
    {
        return $this->existe() ? is_writable($this->ruta) : is_writable(dirname($this->ruta));
    }

    /**
     * Guarda los valores en el .env.
     *
     * @param  array<string, string|bool|null>  $valores
     */
    public function guardar(array $valores): void
    {
        $contenido = $this->existe() ? (string) file_get_contents($this->ruta) : '';

        foreach ($valores as $clave => $valor) {
            $linea = $clave.'='.self::comillas($valor);
            $patron = '/^'.preg_quote($clave, '/').'=.*$/m';

            if (preg_match($patron, $contenido)) {
                // Función (no texto) como reemplazo: así un "$1" en una contraseña no se interpreta.
                $contenido = preg_replace_callback($patron, fn () => $linea, $contenido, 1);
            } else {
                $contenido = rtrim($contenido, "\n").($contenido === '' ? '' : "\n").$linea."\n";
            }
        }

        // Se escribe en un archivo temporal y se renombra: nunca queda un .env a medio escribir.
        $temporal = $this->ruta.'.tmp';
        if (file_put_contents($temporal, $contenido) === false || ! rename($temporal, $this->ruta)) {
            throw new RuntimeException("No se pudo escribir {$this->ruta}. Revisá los permisos de la carpeta.");
        }
    }

    /**
     * Pone el valor entre comillas para que el .env lo lea tal cual.
     *
     * - Comillas simples: el valor se toma literal ($, #, espacios y \ incluidos).
     * - Si el valor tiene una comilla simple: comillas dobles, escapando \ " y $.
     */
    public static function comillas(string|bool|null $valor): string
    {
        if (is_bool($valor)) {
            return $valor ? 'true' : 'false';
        }

        if ($valor === null || $valor === '') {
            return '';
        }

        if (! str_contains($valor, "'")) {
            return "'".$valor."'";
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $valor).'"';
    }

    /**
     * Primer arranque en un servidor nuevo (lo llama bootstrap/app.php).
     *
     * Si no hay .env, lo crea copiando .env.produccion.example y le pone una clave
     * nueva (APP_KEY), para que el instalador web pueda abrir. Devuelve true si lo creó.
     */
    public static function crearSiFalta(string $carpeta): bool
    {
        $env = $carpeta.'/.env';
        $ejemplo = $carpeta.'/.env.produccion.example';

        if (is_file($env) || ! is_file($ejemplo) || ! is_writable($carpeta)) {
            return false;
        }

        $clave = 'base64:'.base64_encode(random_bytes(32));
        $contenido = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$clave, (string) file_get_contents($ejemplo), 1);

        return file_put_contents($env, $contenido) !== false;
    }
}
