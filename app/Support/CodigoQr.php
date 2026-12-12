<?php

namespace App\Support;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Códigos QR para compartir el link del negocio (Sprint 7, HU4, decisión D5).
 *
 * Usa bacon/bacon-qr-code (gratis, licencia BSD, PHP puro): el QR se genera en el propio
 * servidor, sin depender de páginas externas, y funciona en el hosting compartido.
 * - SVG: siempre disponible (texto), se ve nítido en pantalla y al imprimir.
 * - PNG: usa la extensión GD de PHP (Hostinger la trae); sirve para subir a redes.
 */
class CodigoQr
{
    /** QR en SVG, en negro sobre blanco (máximo contraste: lo lee cualquier celular). */
    public static function svg(string $texto, int $tamano = 320): string
    {
        $estilo = new RendererStyle($tamano, 2, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(17, 24, 39)));
        $svg = (new Writer(new ImageRenderer($estilo, new SvgImageBackEnd)))->writeString($texto);

        // Sin la declaración XML del principio se puede poner directo dentro del HTML.
        return trim(preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
    }

    /** ¿Se puede generar PNG en este servidor? (necesita la extensión GD) */
    public static function pngDisponible(): bool
    {
        return extension_loaded('gd');
    }

    /** QR en PNG (para descargar y subir a Instagram, Facebook, etc.). */
    public static function png(string $texto, int $tamano = 800): string
    {
        return (new Writer(new GDLibRenderer($tamano, 4)))->writeString($texto);
    }
}
