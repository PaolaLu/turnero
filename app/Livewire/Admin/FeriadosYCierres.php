<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\EditaBloqueos;
use App\Models\Bloqueo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * Pantalla "Feriados y cierres" (solo admin, Sprint 5 HU1).
 *
 * El admin cierra todo el negocio un día, varios días seguidos o unas horas de un día.
 * En esos horarios no se ofrecen turnos y la vidriera avisa "Cerrado".
 * Solo maneja los bloqueos del negocio (sin profesional); las ausencias van en la pantalla "Ausencias".
 */
class FeriadosYCierres extends Component
{
    use EditaBloqueos;

    protected function bloqueosEditables(): Builder
    {
        return Bloqueo::delNegocio();
    }

    protected function profesionalParaGuardar(): ?int
    {
        return null; // cierre de todo el negocio
    }

    public function render()
    {
        return view('livewire.admin.feriados-y-cierres', [
            // Solo los que no terminaron: los pasados ya no cambian nada.
            'cierres' => Bloqueo::delNegocio()->vigentes()->ordenados()->get(),
            'hoy' => CarbonImmutable::today()->toDateString(),
            'puedeCancelar' => $this->puedeCancelarTurnos(),
        ]);
    }
}
