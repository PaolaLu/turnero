<?php

namespace App\Livewire;

use App\Models\Bloqueo;
use App\Models\Negocio;
use App\Models\Profesional;
use App\Models\Turno;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Agenda de turnos por día (Sprint 3, HU5).
 *
 * - Admin: ve los turnos de todos, filtra por profesional, cancela cualquier turno
 *   y aprueba o rechaza los pendientes (confirmación manual).
 * - Profesional: ve solo sus turnos y no cambia nada (en este sprint).
 */
class Agenda extends Component
{
    /** Día que se muestra, "Y-m-d" (queda en la URL para poder recargar o compartir). */
    #[Url(as: 'dia')]
    public string $fecha = '';

    /** Filtro del admin: id del profesional o "" para todos. */
    #[Url(as: 'profesional')]
    public string $profesionalId = '';

    public ?string $aviso = null;

    public function mount(): void
    {
        // Si el día de la URL no es una fecha válida, se muestra hoy.
        try {
            $this->fecha = $this->fecha !== '' ? CarbonImmutable::createFromFormat('!Y-m-d', $this->fecha)->toDateString() : '';
        } catch (\Throwable) {
            $this->fecha = '';
        }

        $this->fecha = $this->fecha ?: CarbonImmutable::today()->toDateString();
    }

    public function diaAnterior(): void
    {
        $this->moverDias(-1);
    }

    public function diaSiguiente(): void
    {
        $this->moverDias(1);
    }

    public function hoy(): void
    {
        $this->fecha = CarbonImmutable::today()->toDateString();
        $this->aviso = null;
    }

    /** Ir a un día puntual (desde los pendientes o el selector de fecha). */
    public function irA(string $fecha): void
    {
        try {
            $this->fecha = CarbonImmutable::createFromFormat('!Y-m-d', $fecha)->toDateString();
            $this->aviso = null;
        } catch (\Throwable) {
            // Fecha inválida: se queda en el día actual.
        }
    }

    public function aprobar(int $id): void
    {
        $turno = $this->turnoDelAdmin($id);

        if ($turno?->estaPendiente()) {
            $turno->aprobar();
            $this->aviso = 'Turno aprobado.';
        }
    }

    public function rechazar(int $id): void
    {
        $turno = $this->turnoDelAdmin($id);

        if ($turno?->estaPendiente()) {
            $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
            $this->aviso = 'Turno rechazado. El horario quedó libre.';
        }
    }

    /** El admin cancela cualquier turno activo, sin plazo. */
    public function cancelar(int $id): void
    {
        $turno = $this->turnoDelAdmin($id);

        if ($turno && ! $turno->estaCancelado()) {
            $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
            $this->aviso = 'Turno cancelado. El horario quedó libre.';
        }
    }

    public function render()
    {
        $dia = CarbonImmutable::parse($this->fecha);
        $esAdmin = $this->esAdmin();

        $turnos = $this->visibles()
            ->with('cliente', 'profesional.user', 'servicio')
            ->whereBetween('inicio', [$dia->startOfDay(), $dia->endOfDay()])
            ->orderBy('inicio')
            ->get();

        // Pendientes de aprobar (de cualquier día futuro), para que el admin no se los pierda.
        $pendientes = $esAdmin
            ? Turno::with('cliente', 'profesional.user', 'servicio')
                ->where('estado', Turno::PENDIENTE)->where('inicio', '>', now())->orderBy('inicio')->get()
            : collect();

        return view('livewire.agenda', [
            'dia' => $dia,
            'bloqueos' => $this->bloqueosDelDia($dia),
            'esHoy' => $dia->isToday(),
            'esAdmin' => $esAdmin,
            'turnos' => $turnos,
            'pendientes' => $pendientes,
            'profesionales' => $esAdmin ? Profesional::with('user')->orderBy('id')->get() : collect(),
            'negocio' => Negocio::actual(),
        ]);
    }

    /**
     * Cierres del negocio y ausencias de ese día (Sprint 5), para avisarlo arriba de los turnos.
     * El admin ve las de todos (o las del profesional filtrado); el profesional, el negocio y las suyas.
     */
    private function bloqueosDelDia(CarbonImmutable $dia)
    {
        $profesionalId = $this->esAdmin()
            ? ($this->profesionalId !== '' ? (int) $this->profesionalId : null)
            : (auth()->user()->profesional?->id ?? 0);

        return Bloqueo::query()
            ->entreDias($dia, $dia)
            ->when($profesionalId !== null, fn ($q) => $q->where(fn ($q) => $q->whereNull('profesional_id')->orWhere('profesional_id', $profesionalId)))
            ->with('profesional.user')
            ->orderByRaw('profesional_id is not null')
            ->ordenados()
            ->get();
    }

    private function esAdmin(): bool
    {
        return auth()->user()->isAdmin();
    }

    /** Turnos que puede ver el usuario: el admin todos (o los del filtro), el profesional solo los suyos. */
    private function visibles(): Builder
    {
        $query = Turno::query();

        if ($this->esAdmin()) {
            return $this->profesionalId !== '' ? $query->where('profesional_id', (int) $this->profesionalId) : $query;
        }

        // Profesional: solo los suyos (si no tiene perfil, ninguno).
        return $query->where('profesional_id', auth()->user()->profesional?->id ?? 0);
    }

    /** Solo el admin cambia turnos; para cualquier otro devuelve null. */
    private function turnoDelAdmin(int $id): ?Turno
    {
        return $this->esAdmin() ? Turno::find($id) : null;
    }

    private function moverDias(int $dias): void
    {
        $this->fecha = CarbonImmutable::parse($this->fecha)->addDays($dias)->toDateString();
        $this->aviso = null;
    }
}
