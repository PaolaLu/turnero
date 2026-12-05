<?php

namespace App\Livewire;

use App\Livewire\Concerns\EditaBloqueos;
use App\Models\Bloqueo;
use App\Models\Profesional;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Pantalla "Ausencias" (Sprint 5, HU2): vacaciones, un turno médico, un día libre.
 *
 * - Admin: carga, edita y elimina ausencias de cualquier profesional activo (también la suya si atiende).
 * - Profesional: solo las suyas.
 *
 * Una ausencia bloquea solo a ese profesional: con "Cualquiera" se siguen ofreciendo los demás.
 */
class Ausencias extends Component
{
    use EditaBloqueos;

    /** Profesional de la ausencia (solo lo elige el admin). Texto porque viene de un <select>. */
    public string $profesionalId = '';

    private function esAdmin(): bool
    {
        return auth()->user()->isAdmin();
    }

    /** Perfil de profesional del usuario logueado (null si no atiende). */
    private function miPerfil(): ?Profesional
    {
        return auth()->user()->profesional;
    }

    protected function bloqueosEditables(): Builder
    {
        return $this->esAdmin()
            ? Bloqueo::ausencias()
            : Bloqueo::where('profesional_id', $this->miPerfil()?->id ?? 0);
    }

    protected function profesionalParaGuardar(): ?int
    {
        return $this->esAdmin() ? (int) $this->profesionalId : $this->miPerfil()?->id;
    }

    protected function reglasExtra(): array
    {
        return $this->esAdmin()
            ? ['profesionalId' => ['required', Rule::exists('profesionales', 'id')->where('activo', true)]]
            : [];
    }

    protected function cargarExtra(Bloqueo $bloqueo): void
    {
        $this->profesionalId = (string) $bloqueo->profesional_id;
    }

    public function render()
    {
        $esAdmin = $this->esAdmin();

        return view('livewire.ausencias', [
            'esAdmin' => $esAdmin,
            // Un profesional sin perfil (no debería pasar) no puede cargar nada.
            'puedeCargar' => $esAdmin || $this->miPerfil() !== null,
            'ausencias' => $this->bloqueosEditables()->vigentes()->ordenados()->with('profesional.user')->get(),
            'profesionales' => $esAdmin
                ? Profesional::activos()->with('user')->get()->sortBy(fn ($p) => mb_strtolower($p->nombre()))->values()
                : collect(),
            'hoy' => CarbonImmutable::today()->toDateString(),
            'puedeCancelar' => $this->puedeCancelarTurnos(),
        ]);
    }
}
