<?php

namespace App\Livewire;

use App\Exceptions\ReservaRechazada;
use App\Models\HorarioAtencion;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Services\Disponibilidad;
use App\Services\ReservaDeTurnos;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Pantalla "Reservar turno" del cliente (Sprint 3, HU3).
 *
 * Todo en una pantalla, de a un paso: 1) servicio, 2) profesional o "Cualquiera",
 * 3) día, 4) hora, 5) resumen y confirmar. Se puede volver atrás sin perder lo elegido.
 *
 * Cada elección se valida contra lo que realmente se ofrece (no se confía en lo que manda el navegador).
 */
class ReservarTurno extends Component
{
    /** Valor de $profesional para "Cualquiera". */
    public const CUALQUIERA = 'cualquiera';

    public ?int $servicioId = null;

    /** Id del profesional, "cualquiera" o null si todavía no eligió. */
    public ?string $profesional = null;

    /** Día elegido, "Y-m-d". */
    public ?string $fecha = null;

    /** Hora elegida, "H:i". */
    public ?string $hora = null;

    /** Turno ya reservado (se muestra la confirmación). */
    public ?int $turnoId = null;

    /** Mensaje si la reserva se rechazó (ej: el horario se ocupó). */
    public ?string $aviso = null;

    /** Teléfono que se pide antes de confirmar si el cliente no tiene uno cargado (Sprint 4, HU1). */
    public string $telefono = '';

    /**
     * Link directo desde la vidriera (Sprint 7, HU2): /reservar?servicio=3 arranca con
     * ese servicio ya elegido. Si el servicio no se ofrece, se ignora y empieza desde el paso 1.
     */
    public function mount(): void
    {
        $servicio = request()->integer('servicio');

        if ($servicio > 0) {
            $this->elegirServicio($servicio);
        }
    }

    public function elegirServicio(int $id): void
    {
        if (! Servicio::ofrecidos()->whereKey($id)->exists()) {
            return;
        }

        $this->servicioId = $id;
        $this->reset('profesional', 'fecha', 'hora', 'aviso');

        // Si el cliente no elige profesional, se salta ese paso.
        if (Negocio::actual()->eleccion_profesional === Negocio::SOLO_CUALQUIERA) {
            $this->profesional = self::CUALQUIERA;
        }
    }

    public function elegirProfesional(string $valor): void
    {
        if (! $this->opcionesDeProfesional()->has($valor)) {
            return;
        }

        $this->profesional = $valor;
        $this->reset('fecha', 'hora', 'aviso');
    }

    public function elegirDia(string $fecha): void
    {
        if (! $this->dias()->contains(fn ($d) => $d->toDateString() === $fecha)) {
            return;
        }

        $this->fecha = $fecha;
        $this->reset('hora', 'aviso');
    }

    public function elegirHora(string $hora): void
    {
        if (! $this->horarios()->contains($hora)) {
            return;
        }

        $this->hora = $hora;
        $this->aviso = null;
    }

    /** Vuelve al paso anterior, borrando solo la última elección. */
    public function volver(): void
    {
        $this->aviso = null;

        match (true) {
            $this->hora !== null => $this->hora = null,
            $this->fecha !== null => $this->fecha = null,
            $this->profesional !== null && ! $this->sinEleccionDeProfesional() => $this->profesional = null,
            default => $this->reset('servicioId', 'profesional'),
        };
    }

    public function confirmar(ReservaDeTurnos $reservas): void
    {
        if (! $this->servicioId || ! $this->profesional || ! $this->fecha || ! $this->hora) {
            return;
        }

        // Un cliente registrado antes del Sprint 4 no tiene teléfono: se lo pide acá y se guarda en su cuenta.
        $cliente = auth()->user();
        if (! $cliente->telefono) {
            $this->validate(['telefono' => User::reglasTelefono()]);
            $cliente->update(['telefono' => trim($this->telefono)]);
        }

        try {
            $turno = $reservas->reservar(
                $cliente,
                Servicio::findOrFail($this->servicioId),
                $this->profesional === self::CUALQUIERA ? null : Profesional::find($this->profesional),
                CarbonImmutable::parse($this->fecha.' '.$this->hora),
            );
        } catch (ReservaRechazada $e) {
            $this->aviso = $e->getMessage();
            $this->hora = null; // que elija otro horario

            return;
        }

        $this->turnoId = $turno->id;
    }

    /** Empezar otra reserva desde cero. */
    public function otraReserva(): void
    {
        $this->reset();
    }

    public function render()
    {
        $negocio = Negocio::actual();
        $turno = $this->turnoId ? Turno::with('profesional.user', 'servicio')->find($this->turnoId) : null;

        $topeAlcanzado = ! $turno && $negocio->tieneTopeDeTurnos()
            && auth()->user()->turnos()->activos()->futuros()->count() >= $negocio->turnos_futuros_maximo;

        return view('livewire.reservar-turno', [
            'negocio' => $negocio,
            'turno' => $turno,
            'topeAlcanzado' => $topeAlcanzado,
            'servicios' => Servicio::ofrecidos()->ordenados()->get(), // mismo orden que la vidriera (Sprint 7, HU2)
            'servicio' => $this->servicio(),
            'opcionesProfesional' => $this->servicioId ? $this->opcionesDeProfesional() : collect(),
            'dias' => $this->servicioId && $this->profesional && ! $this->fecha ? $this->dias() : collect(),
            'horarios' => $this->fecha && ! $this->hora ? $this->horarios() : collect(),
            'nombreProfesional' => $this->nombreProfesional(),
        ]);
    }

    /** Día legible: "Lunes 7/12". */
    public static function diaTexto(CarbonImmutable $dia): string
    {
        return HorarioAtencion::DIAS[$dia->dayOfWeekIso].' '.$dia->format('j/n');
    }

    private function servicio(): ?Servicio
    {
        return $this->servicioId ? Servicio::find($this->servicioId) : null;
    }

    private function sinEleccionDeProfesional(): bool
    {
        return Negocio::actual()->eleccion_profesional === Negocio::SOLO_CUALQUIERA;
    }

    /**
     * Opciones del paso 2: id => nombre, más "Cualquiera" si la regla lo permite.
     *
     * @return Collection<string, string>
     */
    private function opcionesDeProfesional(): Collection
    {
        $servicio = $this->servicio();
        if (! $servicio) {
            return collect();
        }

        $opciones = (new Disponibilidad)->profesionalesPara($servicio)
            ->mapWithKeys(fn (Profesional $p) => [(string) $p->id => $p->nombre()]);

        if (Negocio::actual()->eleccion_profesional !== Negocio::SOLO_ELEGIR) {
            $opciones = collect([self::CUALQUIERA => 'Cualquiera (el primero disponible)'])->union($opciones); // union: merge renumeraría los ids
        }

        return $opciones;
    }

    /** @return Collection<int, CarbonImmutable> */
    private function dias(): Collection
    {
        $servicio = $this->servicio();

        return $servicio ? (new Disponibilidad)->diasDisponibles($servicio, $this->profesionalElegido()) : collect();
    }

    /** @return Collection<int, string> horas "H:i" libres del día elegido */
    private function horarios(): Collection
    {
        $servicio = $this->servicio();
        if (! $servicio || ! $this->fecha) {
            return collect();
        }

        $dia = CarbonImmutable::parse($this->fecha);
        $disponibilidad = new Disponibilidad;
        $profesional = $this->profesionalElegido();

        $horarios = $profesional
            ? $disponibilidad->horariosLibres($servicio, $profesional, $dia)
            : $disponibilidad->horariosLibresCualquiera($servicio, $dia)->pluck('inicio');

        return $horarios->map(fn ($h) => $h->format('H:i'))->values();
    }

    private function profesionalElegido(): ?Profesional
    {
        return $this->profesional && $this->profesional !== self::CUALQUIERA
            ? Profesional::with('user')->find($this->profesional)
            : null;
    }

    private function nombreProfesional(): ?string
    {
        if ($this->profesional === self::CUALQUIERA) {
            return $this->sinEleccionDeProfesional() ? 'Lo asigna el negocio' : 'Cualquiera';
        }

        return $this->profesionalElegido()?->nombre();
    }
}
