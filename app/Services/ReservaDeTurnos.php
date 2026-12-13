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

            // Sprint 8, HU4: si el negocio cobra seña (y el servicio tiene precio), el turno
            // queda esperando el pago y el horario se reserva por unos minutos.
            $sena = $negocio->cobraSena() ? $negocio->senaPara($servicio->precio) : null;

            return Turno::create([
                'cliente_id' => $cliente->id,
                'profesional_id' => $asignado->id,
                'servicio_id' => $servicio->id,
                'inicio' => $inicio,
                'fin' => $inicio->addMinutes($servicio->duracion_minutos),
                'duracion_minutos' => $servicio->duracion_minutos,
                'precio' => $servicio->precio,
                'estado' => match (true) {
                    $sena !== null => Turno::ESPERANDO_PAGO,
                    $negocio->confirmacionManual() => Turno::PENDIENTE,
                    default => Turno::CONFIRMADO,
                },
                'sena_monto' => $sena,
                'sena_vence_at' => $sena !== null ? now()->addMinutes($negocio->sena_minutos_para_pagar) : null,
            ]);
        });

        // Email al cliente (Sprint 4, HU3), fuera de la transacción: solo si la reserva quedó guardada.
        // Con seña, los emails salen recién cuando el negocio registra que la recibió (Sprint 9).
        if (! $turno->esperandoPago()) {
            $turno->avisarAlCliente($turno->estaPendiente() ? TurnoActualizado::PENDIENTE : TurnoActualizado::RESERVADO);
            $turno->avisarAlNegocio($turno->estaPendiente() ? AvisoAlNegocio::PARA_APROBAR : AvisoAlNegocio::NUEVO);
        }

        // Sprint 8, HU2: si estaba en la lista de espera de ese día, ya no hace falta.
        app(ListaDeEspera::class)->quitarAlReservar($turno);

        return $turno;
    }

    /**
     * Reprograma un turno (Sprint 5, HU4): cambia el mismo turno de día, hora y/o profesional.
     *
     * - Se usa la duración guardada en el turno (por si después cambió la del servicio).
     * - Su propio horario no lo bloquea (se puede correr un rato).
     * - Si lo cambia el negocio queda confirmado; si lo cambia el cliente sigue la regla de confirmación.
     * - Se vuelve a mandar el recordatorio para el horario nuevo.
     * - El cliente recibe el email "Tu turno cambió" con el horario anterior y el nuevo.
     *
     * @param  string  $por  Turno::CANCELADO_POR_NEGOCIO o Turno::CANCELADO_POR_CLIENTE (quién lo cambia)
     *
     * @throws ReservaRechazada
     */
    public function reprogramar(Turno $turno, Profesional $profesional, CarbonInterface $inicio, string $por): Turno
    {
        $negocio = Negocio::actual();
        $inicio = CarbonImmutable::instance($inicio);

        DB::transaction(function () use ($negocio, $turno, $profesional, $inicio, $por) {
            // Bloqueo del turno y de los profesionales (el de antes y el nuevo), como al reservar.
            $turno = Turno::whereKey($turno->id)->lockForUpdate()->firstOrFail();
            Profesional::whereKey([$turno->profesional_id, $profesional->id])->lockForUpdate()->get();

            if (! $turno->sePuedeReprogramar()) {
                throw ReservaRechazada::noSePuedeReprogramar();
            }

            // El cliente: dentro del plazo y de la cantidad de cambios (regla del negocio), y con el mismo profesional.
            $porCliente = $por === Turno::CANCELADO_POR_CLIENTE;
            if ($porCliente && (! $turno->clientePuedeReprogramar($negocio) || $profesional->id !== $turno->profesional_id)) {
                throw ReservaRechazada::clienteNoPuedeReprogramar();
            }

            if ($turno->profesional_id === $profesional->id && $turno->inicio->equalTo($inicio)) {
                throw ReservaRechazada::mismoHorario();
            }

            $servicio = $this->servicioConDuracionDe($turno);
            $disponibilidad = (new Disponibilidad($negocio))->sinContar($turno);

            if (! $disponibilidad->profesionalesPara($servicio)->contains('id', $profesional->id)) {
                throw ReservaRechazada::servicioNoDisponible();
            }

            if (! $disponibilidad->estaLibre($servicio, $profesional, $inicio)) {
                throw ReservaRechazada::horarioOcupado();
            }

            $estado = $por === Turno::CANCELADO_POR_CLIENTE && $negocio->confirmacionManual()
                ? Turno::PENDIENTE
                : Turno::CONFIRMADO;

            $turno->update([
                'profesional_id' => $profesional->id,
                'inicio_anterior' => $turno->inicio,
                'inicio' => $inicio,
                'fin' => $inicio->addMinutes($turno->duracion_minutos),
                'estado' => $estado,
                'reprogramado_por' => $por,
                'reprogramado_at' => now(),
                'recordatorio_enviado_at' => null,
                'reprogramaciones_cliente' => $turno->reprogramaciones_cliente + ($porCliente ? 1 : 0),
            ]);
        });

        $turno->refresh();
        $turno->avisarAlCliente(TurnoActualizado::REPROGRAMADO);

        // Sprint 8, HU2: el horario de antes quedó libre (lista de espera de ese día) y,
        // si el cliente esperaba lugar en el día nuevo, ya no hace falta.
        $listaDeEspera = app(ListaDeEspera::class);
        $listaDeEspera->quitarAlReservar($turno);
        $listaDeEspera->avisarLugarLiberado($turno->inicio_anterior);

        // HU5: si lo cambió el cliente, el negocio se entera (según la regla de avisos).
        if ($por === Turno::CANCELADO_POR_CLIENTE) {
            $turno->avisarAlNegocio($turno->estaPendiente() ? AvisoAlNegocio::PARA_APROBAR : AvisoAlNegocio::REPROGRAMADO_POR_CLIENTE);
        }

        return $turno;
    }

    /**
     * El servicio del turno con la duración que tenía al reservar.
     * Es una copia en memoria: no se guarda.
     */
    public function servicioConDuracionDe(Turno $turno): Servicio
    {
        $servicio = clone $turno->servicio;
        $servicio->duracion_minutos = $turno->duracion_minutos;

        return $servicio;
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
