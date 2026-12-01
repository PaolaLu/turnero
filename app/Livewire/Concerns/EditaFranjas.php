<?php

namespace App\Livewire\Concerns;

use App\Models\HorarioAtencion;
use Illuminate\Validation\ValidationException;

/**
 * Editor de franjas horarias por día de la semana, compartido por
 * "Mi negocio" y el horario de cada profesional.
 *
 * El componente que lo usa tiene la propiedad pública $horarios:
 * [1 => [['apertura' => '09:00', 'cierre' => '13:00'], ...], 2 => [], ...]
 * Un día con la lista vacía está cerrado (o el profesional no atiende).
 */
trait EditaFranjas
{
    /**
     * Arma $horarios con los 7 días vacíos y le carga las franjas dadas.
     *
     * @param  iterable<object{dia_semana: int, apertura: string, cierre: string}>  $franjas
     */
    protected function cargarFranjas(iterable $franjas): void
    {
        $this->horarios = [];

        foreach (array_keys(HorarioAtencion::DIAS) as $dia) {
            $this->horarios[$dia] = [];
        }

        foreach ($franjas as $franja) {
            $this->horarios[$franja->dia_semana][] = [
                'apertura' => substr($franja->apertura, 0, 5),
                'cierre' => substr($franja->cierre, 0, 5),
            ];
        }
    }

    /**
     * Agrega una franja vacía al día (si el día estaba cerrado, pasa a abierto).
     */
    public function agregarFranja(int $dia): void
    {
        if (isset($this->horarios[$dia])) {
            $this->horarios[$dia][] = ['apertura' => null, 'cierre' => null];
        }
    }

    public function quitarFranja(int $dia, int $indice): void
    {
        unset($this->horarios[$dia][$indice]);
        $this->horarios[$dia] = array_values($this->horarios[$dia] ?? []);
        $this->resetValidation();
    }

    /** Reglas de validación de las franjas (se suman a las del componente). */
    protected function reglasFranjas(): array
    {
        return [
            'horarios' => ['array'],
            'horarios.*' => ['array'],
            'horarios.*.*.apertura' => ['required', 'date_format:H:i'],
            'horarios.*.*.cierre' => ['required', 'date_format:H:i', 'after:horarios.*.*.apertura'],
        ];
    }

    protected function mensajesFranjas(): array
    {
        return [
            'horarios.*.*.apertura.required' => 'Indicá la hora de apertura.',
            'horarios.*.*.cierre.required' => 'Indicá la hora de cierre.',
            'horarios.*.*.cierre.after' => 'El cierre tiene que ser después de la apertura.',
        ];
    }

    /**
     * Dentro de un mismo día, las franjas no se pueden pisar (ej: 9-13 y 12-18).
     * Se valida aparte porque las reglas de Laravel comparan campo contra campo,
     * no una lista contra sí misma.
     */
    protected function validarFranjasSinSuperponer(): void
    {
        foreach ($this->horarios as $dia => $franjas) {
            $ordenadas = collect($franjas)->sortBy('apertura')->values();

            for ($i = 1; $i < $ordenadas->count(); $i++) {
                if ($ordenadas[$i]['apertura'] < $ordenadas[$i - 1]['cierre']) {
                    throw ValidationException::withMessages([
                        "horarios.{$dia}" => 'Las franjas de '.HorarioAtencion::DIAS[$dia].' se superponen.',
                    ]);
                }
            }
        }
    }
}
