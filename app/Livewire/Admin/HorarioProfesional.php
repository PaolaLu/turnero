<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\EditaFranjas;
use App\Models\HorarioAtencion;
use App\Models\Profesional;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Pantalla "Horario de <profesional>" (solo admin).
 *
 * Por defecto el profesional atiende en el horario del negocio. Con "Horario propio"
 * se cargan sus franjas, que tienen que quedar dentro del horario del negocio.
 */
class HorarioProfesional extends Component
{
    use EditaFranjas;

    public Profesional $profesional;

    /** true = horario propio; false = igual que el negocio. */
    public bool $horarioPropio = false;

    /** @var array<int, list<array{apertura: ?string, cierre: ?string}>> */
    public array $horarios = [];

    public function mount(Profesional $profesional): void
    {
        $this->profesional = $profesional;
        $this->horarioPropio = (bool) $profesional->horario_propio;

        // Si todavía no tiene horario propio, arrancamos con una copia del negocio para editar.
        $this->cargarFranjas($this->horarioPropio
            ? $profesional->horarios
            : HorarioAtencion::orderBy('dia_semana')->orderBy('apertura')->get());
    }

    protected function rules(): array
    {
        return ['horarioPropio' => ['boolean']] + $this->reglasFranjas();
    }

    protected function messages(): array
    {
        return $this->mensajesFranjas();
    }

    public function guardar(): void
    {
        if ($this->horarioPropio) {
            $this->validate();
            $this->validarFranjasSinSuperponer();
            $this->validarDentroDelNegocio();
        }

        DB::transaction(function () {
            $this->profesional->update(['horario_propio' => $this->horarioPropio]);

            // Reemplazamos todas sus franjas (son pocas). Sin horario propio no se guarda ninguna.
            $this->profesional->horarios()->delete();
            if ($this->horarioPropio) {
                foreach ($this->horarios as $dia => $franjas) {
                    foreach ($franjas as $franja) {
                        $this->profesional->horarios()->create(['dia_semana' => $dia] + $franja);
                    }
                }
            }
        });

        $this->dispatch('horario-guardado');
    }

    /**
     * Cada franja del profesional tiene que entrar completa en alguna franja del negocio
     * de ese día (ej: si el negocio abre de 9 a 13, no puede atender de 8 a 12).
     */
    private function validarDentroDelNegocio(): void
    {
        $negocio = HorarioAtencion::orderBy('apertura')->get()->groupBy('dia_semana');

        foreach ($this->horarios as $dia => $franjas) {
            $delDia = $negocio->get($dia, collect());

            foreach ($franjas as $franja) {
                $entra = $delDia->contains(fn ($n) => $franja['apertura'] >= substr($n->apertura, 0, 5)
                    && $franja['cierre'] <= substr($n->cierre, 0, 5));

                if (! $entra) {
                    $nombreDia = HorarioAtencion::DIAS[$dia];

                    throw ValidationException::withMessages([
                        "horarios.{$dia}" => $delDia->isEmpty()
                            ? "El negocio está cerrado los {$nombreDia}: no se puede atender ese día."
                            : "El horario del {$nombreDia} tiene que estar dentro del horario del negocio ("
                                .$delDia->map->resumen()->join(', ', ' y ').').',
                    ]);
                }
            }
        }
    }

    public function render()
    {
        return view('livewire.admin.horario-profesional', [
            'dias' => HorarioAtencion::DIAS,
            'semanaNegocio' => HorarioAtencion::semana(),
        ]);
    }
}
