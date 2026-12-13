<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Falló una llamada a Mercado Pago (Sprint 8). El mensaje está pensado para el dueño del negocio.
 */
class MercadoPagoError extends RuntimeException
{
    public static function sinCredenciales(): self
    {
        return new self('Todavía no cargaste las credenciales de Mercado Pago.');
    }

    public static function credencialInvalida(): self
    {
        return new self('Mercado Pago no aceptó el Access Token. Revisá que lo hayas copiado completo (empieza con APP_USR- o TEST-).');
    }

    public static function sinConexion(): self
    {
        return new self('No pudimos conectarnos con Mercado Pago. Probá de nuevo en unos minutos.');
    }

    public static function respuestaInesperada(int $status): self
    {
        return new self("Mercado Pago respondió con un error ({$status}). Probá de nuevo en unos minutos.");
    }
}
