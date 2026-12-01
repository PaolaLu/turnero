<?php

namespace App\Livewire;

use App\Models\Negocio;
use App\Models\Turno;
use Livewire\Component;

/**
 * "Mis turnos" del cliente (Sprint 3, HU4): próximos y anteriores, y cancelar dentro del plazo.
 *
 * El cliente solo ve y cancela sus propios turnos.
 */
class MisTurnos extends Component
{
    /** Cuántos turnos anteriores se muestran (los más recientes). */
    public const ANTERIORES = 20;

    /** Aviso después de cancelar o si no se pudo. */
    public ?string $aviso = null;

    public function cancelar(int $id): void
    {
        // Siempre dentro de los turnos del cliente: un id ajeno no se encuentra.
        $turno = auth()->user()->turnos()->find($id);

        if (! $turno || ! $turno->clientePuedeCancelar(Negocio::actual())) {
            $this->aviso = 'Ese turno ya no se puede cancelar desde acá. Comunicate con el negocio.';

            return;
        }

        $turno->cancelar(Turno::CANCELADO_POR_CLIENTE);
        $this->aviso = 'Turno cancelado. El horario quedó libre.';
    }

    public function render()
    {
        $turnos = auth()->user()->turnos()->with('profesional.user', 'servicio');

        return view('livewire.mis-turnos', [
            'negocio' => Negocio::actual(),
            'proximos' => (clone $turnos)->activos()->where('fin', '>', now())->orderBy('inicio')->get(),
            'anteriores' => (clone $turnos)
                ->where(fn ($q) => $q->where('estado', Turno::CANCELADO)->orWhere('fin', '<=', now()))
                ->orderByDesc('inicio')->limit(self::ANTERIORES)->get(),
        ]);
    }
}
