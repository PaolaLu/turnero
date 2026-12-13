<?php

namespace App\Services;

use App\Exceptions\EsperaRechazada;
use App\Models\Espera;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Notifications\LugarLiberado;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Lista de espera (Sprint 8, HU2).
 *
 * - El cliente se anota en un día completo para un servicio, con un profesional o con cualquiera (D8).
 * - Cuando se libera un horario (cancelación o cambio de turno), se avisa por email a todos los
 *   anotados de ese día que entran en algún horario libre; el primero que reserva gana (D7).
 * - Al reservar ese servicio ese día, la anotación del cliente se borra sola.
 * - Las anotaciones de días pasados las borra el cron (turnero:limpiar-esperas).
 * - Todo depende de la regla "Lista de espera" del negocio (activada por defecto).
 */
class ListaDeEspera
{
    /** Cuántas anotaciones vigentes puede tener cada cliente. */
    public const MAXIMO_POR_CLIENTE = 5;

    /** Para no mandar un email por cada cancelación: a la misma persona, como mucho uno por hora. */
    public const MINUTOS_ENTRE_AVISOS = 60;

    /**
     * Anota al cliente. Solo en días dentro del plazo de reserva, que se atienden y que están completos.
     *
     * @throws EsperaRechazada
     */
    public function anotar(User $cliente, Servicio $servicio, ?Profesional $profesional, CarbonInterface $fecha): Espera
    {
        $negocio = Negocio::actual();
        $dia = CarbonImmutable::instance($fecha)->startOfDay();
        $disponibilidad = new Disponibilidad($negocio);

        if (! $negocio->lista_de_espera) {
            throw EsperaRechazada::desactivada();
        }

        if ($dia->lt($disponibilidad->primerDia()) || $dia->gt($disponibilidad->ultimoDia())) {
            throw EsperaRechazada::fueraDeFecha();
        }

        $profesionales = $disponibilidad->profesionalesPara($servicio);
        if ($profesionales->isEmpty() || ($profesional && ! $profesionales->contains('id', $profesional->id))) {
            throw EsperaRechazada::servicioNoDisponible();
        }

        if ($this->hayLugar($disponibilidad, $servicio, $profesional, $dia)) {
            throw EsperaRechazada::hayLugar();
        }

        // Sin turnos ese día y sin horarios libres = el negocio no atiende (cerrado, feriado, ausencia).
        $ids = $profesional ? [$profesional->id] : $profesionales->pluck('id')->all();
        if (! Turno::activos()->whereIn('profesional_id', $ids)->whereDate('inicio', $dia->toDateString())->exists()) {
            throw EsperaRechazada::noSeAtiende();
        }

        $yaAnotado = Espera::where('cliente_id', $cliente->id)
            ->where('servicio_id', $servicio->id)
            ->where('profesional_id', $profesional?->id) // where(..., null) = "is null"
            ->delDia($dia)
            ->exists();
        if ($yaAnotado) {
            throw EsperaRechazada::yaAnotado();
        }

        if (Espera::where('cliente_id', $cliente->id)->vigentes()->count() >= self::MAXIMO_POR_CLIENTE) {
            throw EsperaRechazada::maximo(self::MAXIMO_POR_CLIENTE);
        }

        return Espera::create([
            'cliente_id' => $cliente->id,
            'servicio_id' => $servicio->id,
            'profesional_id' => $profesional?->id,
            'fecha' => $dia->toDateString(),
        ]);
    }

    /**
     * Se liberó un horario ese día: avisa a los anotados que ahora tienen lugar.
     * Devuelve a cuántas personas les mandó el email.
     */
    public function avisarLugarLiberado(CarbonInterface $dia): int
    {
        $negocio = Negocio::actual();

        if (! $negocio->lista_de_espera) {
            return 0;
        }

        $disponibilidad = new Disponibilidad($negocio);
        $hace = now()->subMinutes(self::MINUTOS_ENTRE_AVISOS);
        $avisados = 0;

        $esperas = Espera::with('cliente', 'servicio', 'profesional')
            ->delDia($dia)
            ->where(fn ($q) => $q->whereNull('avisado_at')->orWhere('avisado_at', '<', $hace))
            ->orderBy('id') // por orden de llegada
            ->get();

        foreach ($esperas as $espera) {
            if (! $espera->cliente || ! $this->hayLugar($disponibilidad, $espera->servicio, $espera->profesional, $espera->fecha)) {
                continue;
            }

            $espera->cliente->notify(new LugarLiberado($espera));
            $espera->update(['avisado_at' => now()]);
            $avisados++;
        }

        return $avisados;
    }

    /** El cliente reservó: deja de esperar ese servicio ese día (con cualquier profesional). */
    public function quitarAlReservar(Turno $turno): void
    {
        Espera::where('cliente_id', $turno->cliente_id)
            ->where('servicio_id', $turno->servicio_id)
            ->delDia($turno->inicio)
            ->delete();
    }

    /** Borra las anotaciones de días que ya pasaron (lo corre el cron una vez por día). */
    public function limpiarVencidas(): int
    {
        return Espera::whereDate('fecha', '<', CarbonImmutable::today()->toDateString())->delete();
    }

    /**
     * Anotaciones de un día para la Agenda (el admin, todas; el profesional, las suyas y las de "cualquiera").
     *
     * @return Collection<int, Espera>
     */
    public function delDia(CarbonInterface $dia, ?int $profesionalId = null): Collection
    {
        return Espera::with('cliente', 'servicio', 'profesional.user')
            ->delDia($dia)
            ->when($profesionalId !== null, fn ($q) => $q->where(fn ($q) => $q->whereNull('profesional_id')->orWhere('profesional_id', $profesionalId)))
            ->orderBy('id')
            ->get();
    }

    /** ¿Hay algún horario libre ese día para el servicio, con ese profesional o con cualquiera? */
    private function hayLugar(Disponibilidad $disponibilidad, ?Servicio $servicio, ?Profesional $profesional, CarbonInterface $dia): bool
    {
        if (! $servicio) {
            return false;
        }

        // Solo profesionales activos que hacen el servicio (uno pudo dejar de hacerlo después de anotarse).
        $profesionales = $disponibilidad->profesionalesPara($servicio)
            ->when($profesional, fn ($c) => $c->where('id', $profesional->id));

        return $profesionales->contains(fn (Profesional $p) => $disponibilidad->horariosLibres($servicio, $p, $dia)->isNotEmpty());
    }
}
