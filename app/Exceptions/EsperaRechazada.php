<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * No se pudo anotar al cliente en la lista de espera (Sprint 8, HU2).
 * El mensaje está pensado para mostrárselo al cliente.
 */
class EsperaRechazada extends RuntimeException
{
    public static function desactivada(): self
    {
        return new self('El negocio no usa lista de espera.');
    }

    public static function fueraDeFecha(): self
    {
        return new self('Elegí un día dentro de las fechas en que se puede reservar.');
    }

    public static function servicioNoDisponible(): self
    {
        return new self('Ese servicio no está disponible con ese profesional.');
    }

    public static function hayLugar(): self
    {
        return new self('¡Ese día todavía hay horarios libres! Reservá directamente.');
    }

    public static function noSeAtiende(): self
    {
        return new self('Ese día no se atiende. Elegí otro.');
    }

    public static function yaAnotado(): self
    {
        return new self('Ya estás en la lista de espera de ese día.');
    }

    public static function maximo(int $maximo): self
    {
        return new self("Ya estás anotado en {$maximo} listas de espera, que es el máximo. Borrá alguna desde \"Mis turnos\".");
    }
}
