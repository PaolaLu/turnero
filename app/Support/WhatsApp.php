<?php

namespace App\Support;

use App\Models\Negocio;
use App\Models\Turno;

/**
 * Links de WhatsApp con mensaje listo (Sprint 7, HU3, decisiones D6 y D7).
 *
 * Usa links wa.me: son gratis, no necesitan la API oficial ni una cuenta especial.
 * Al tocarlos se abre WhatsApp (en el celular o en WhatsApp Web) con el chat y el
 * texto escrito; la persona revisa el mensaje y lo manda ella.
 */
class WhatsApp
{
    /** Código de Argentina + 9 de celular, para números cargados sin "+". */
    public const PREFIJO_ARGENTINA = '549';

    /** Tipos de mensaje que el negocio le puede mandar al cliente desde la Agenda. */
    public const CONFIRMACION = 'confirmacion';

    public const RECORDATORIO = 'recordatorio';

    public const CAMBIO = 'cambio';

    /**
     * Número en el formato que pide wa.me: solo dígitos, con código de país.
     * Sin "+" se asume un celular argentino cargado con código de área, sin 0 ni 15
     * (ej: "11 2345-6789" pasa a "5491123456789"). Con "+" se respeta lo cargado.
     */
    public static function numero(?string $telefono): ?string
    {
        if (! $telefono || ! preg_match('/[0-9]/', $telefono)) {
            return null;
        }

        $digitos = preg_replace('/[^0-9]/', '', $telefono);

        return str_starts_with(trim($telefono), '+') ? $digitos : self::PREFIJO_ARGENTINA.ltrim($digitos, '0');
    }

    /** Link al chat, con un texto ya escrito si se pasa. Null si no hay número. */
    public static function url(?string $telefono, ?string $texto = null): ?string
    {
        $numero = self::numero($telefono);
        if (! $numero) {
            return null;
        }

        return 'https://wa.me/'.$numero.($texto ? '?text='.rawurlencode($texto) : '');
    }

    /** Mensaje con el que un visitante de la vidriera le escribe al negocio. */
    public static function textoConsulta(Negocio $negocio): string
    {
        return "Hola {$negocio->nombre}! Quiero consultar por un turno.";
    }

    /** Tipos de mensaje que tienen sentido para este turno: tipo => nombre del botón. */
    public static function opcionesPara(Turno $turno): array
    {
        if ($turno->estaCancelado()) {
            return [];
        }

        $opciones = [
            self::CONFIRMACION => 'Confirmación',
            self::RECORDATORIO => 'Recordatorio',
        ];

        if ($turno->cuandoAnteriorTexto()) {
            $opciones[self::CAMBIO] = 'Cambio de horario';
        }

        return $opciones;
    }

    /**
     * Texto listo para mandarle al cliente sobre su turno (3 textos fijos, decisión D7).
     * Ej: "Hola Carla! Te confirmamos tu turno en Peluquería Lola: Corte con Ana, el lunes 7/12 a las 10:00. ¡Te esperamos!"
     */
    public static function textoTurno(Turno $turno, string $tipo, Negocio $negocio): string
    {
        $nombre = strtok($turno->cliente->name, ' ') ?: $turno->cliente->name;
        $detalle = $turno->servicio->nombre.' con '.$turno->profesional->nombre();
        $cuando = self::minusculaInicial($turno->cuandoTexto());

        return match ($tipo) {
            self::RECORDATORIO => "Hola {$nombre}! Te recordamos tu turno en {$negocio->nombre}: {$detalle}, el {$cuando}. Si no podés venir, avisanos por acá.",
            self::CAMBIO => "Hola {$nombre}! Tu turno en {$negocio->nombre} cambió de horario: ahora es el {$cuando} ({$detalle}). Antes era el "
                .self::minusculaInicial((string) $turno->cuandoAnteriorTexto()).'.',
            default => "Hola {$nombre}! Te confirmamos tu turno en {$negocio->nombre}: {$detalle}, el {$cuando}. ¡Te esperamos!",
        };
    }

    /** "Lunes 7/12 a las 10:00" => "lunes 7/12 a las 10:00" (para usar en medio de una frase). */
    private static function minusculaInicial(string $texto): string
    {
        return mb_strtolower(mb_substr($texto, 0, 1)).mb_substr($texto, 1);
    }
}
