<?php

namespace App\Services;

use App\Exceptions\ReservaRechazada;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\AvisoAlNegocio;
use App\Notifications\TurnoActualizado;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Reserva un turno aplicando las reglas del negocio (Sprint 3, HU2).
 *
 * Todo pasa dentro de una transacción que bloquea las filas del cliente y de los profesionales
 * (SELECT ... FOR UPDATE en MySQL). Así, si dos clientes confirman el mismo horario a la vez,
 * el segundo espera, vuelve a calcular la disponibilidad y recibe "Ese horario se acaba de ocupar".
 * No hace falta ningún proceso ni paquete extra: funciona en el hosting compartido.
 */
class ReservaDeTurnos
{
    /**
     * @param  Profesional|null  $profesional  null = "Cualquiera" (lo asigna el sistema)
     *
     * @throws ReservaRechazada
     */
    public function reservar(User $cliente, Servicio $servicio, ?Profesional $profesional, CarbonInterface $inicio): Turno
    {
        $negocio = Negocio::actual();
        $inicio = CarbonImmutable::instance($inicio);

        if (! $cliente->isCliente()) {
            throw ReservaRechazada::soloClientes();
        }

        // Regla "Elección de profesional".
        if ($negocio->eleccion_profesional === Negocio::SOLO_CUALQUIERA) {
            $profesional = null;
        } elseif ($negocio->eleccion_profesional === Negocio::SOLO_ELEGIR && ! $profesional) {
            throw ReservaRechazada::faltaProfesional();
        }

        $turno = DB::transaction(function () use ($negocio, $cliente, $servicio, $profesional, $inicio) {
            // Bloqueo del cliente: dos reservas suyas a la vez no pueden pasar juntas el tope.
            User::whereKey($cliente->id)->lockForUpdate()->first();
            $this->controlarTope($negocio, $cliente);

            $disponibilidad = new Disponibilidad($negocio);
            $candidatos = $disponibilidad->profesionalesPara($servicio);

            if ($profesional && ! $candidatos->contains('id', $profesional->id)) {
                throw ReservaRechazada::servicioNoDisponible();
            }

            // Bloqueo de los profesionales involucrados antes de mirar sus turnos.
            $ids = $profesional ? [$profesional->id] : $candidatos->pluck('id')->all();
            Profesional::whereKey($ids)->lockForUpdate()->get();

            $asignado = $profesional
                ? ($disponibilidad->estaLibre($servicio, $profesional, $inicio) ? $profesional : null)
                : $disponibilidad->elegirProfesional($servicio, $inicio);

            if (! $asignado) {
                throw ReservaRechazada::horarioOcupado();
            }

            return Turno::create([
                'cliente_id' => $cliente->id,
                'profesional_id' => $asignado->id,
                'servicio_id' => $servicio->id,
                'inicio' => $inicio,
                'fin' => $inicio->addMinutes($servicio->duracion_minutos),
                'duracion_minutos' => $servicio->duracion_minutos,
                'precio' => $servicio->precio,
                'estado' => $negocio->confirmacionManual() ? Turno::PENDIENTE : Turno::CONFIRMADO,
            ]);
        });

        // Email al cliente (Sprint 4, HU3), fuera de la transacción: solo si la reserva quedó guardada.
        $turno->avisarAlCliente($turno->estaPendiente() ? TurnoActualizado::PENDIENTE : TurnoActualizado::RESERVADO);
        $turno->avisarAlNegocio($turno->estaPendiente() ? AvisoAlNegocio::PARA_APROBAR : AvisoAlNegocio::NUEVO);

        return $turno;
    }

    /** Regla "Turnos futuros por cliente" (0 = sin límite). */
    private function controlarTope(Negocio $negocio, User $cliente): void
    {
        if (! $negocio->tieneTopeDeTurnos()) {
            return;
        }

        $futuros = Turno::where('cliente_id', $cliente->id)->activos()->futuros()->count();

        if ($futuros >= $negocio->turnos_futuros_maximo) {
            throw ReservaRechazada::topeDeTurnos($negocio->turnos_futuros_maximo);
        }
    }
}
