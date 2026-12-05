<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * No se pudo reservar el turno. El mensaje está pensado para mostrárselo al cliente.
 */
class ReservaRechazada extends RuntimeException
{
    public static function horarioOcupado(): self
    {
        return new self('Ese horario se acaba de ocupar. Elegí otro, por favor.');
    }

    public static function topeDeTurnos(int $tope): self
    {
        return new self($tope === 1
            ? 'Ya tenés un turno reservado. Podés reservar otro cuando pase o si lo cancelás.'
            : "Ya tenés {$tope} turnos reservados, que es el máximo. Podés reservar otro cuando pase alguno o si cancelás uno.");
    }

    public static function soloClientes(): self
    {
        return new self('Solo los clientes pueden reservar turnos.');
    }

    public static function faltaProfesional(): self
    {
        return new self('Elegí con qué profesional querés el turno.');
    }

    public static function servicioNoDisponible(): self
    {
        return new self('Ese servicio no está disponible con ese profesional.');
    }

    /** Sprint 5, HU4: el turno ya pasó o está cancelado. */
    public static function noSePuedeReprogramar(): self
    {
        return new self('Este turno ya no se puede reprogramar.');
    }

    public static function mismoHorario(): self
    {
        return new self('Elegí un día, horario o profesional distinto al que ya tiene.');
    }

    /** Sprint 5, HU5: el cliente ya no puede cambiar este turno (plazo o cantidad de cambios). */
    public static function clienteNoPuedeReprogramar(): self
    {
        return new self('Este turno ya no se puede cambiar desde acá. Comunicate con el negocio.');
    }
}
