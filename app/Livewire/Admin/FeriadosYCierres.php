<?php

namespace App\Livewire\Admin;

use App\Models\Bloqueo;
use Carbon\CarbonImmutable;
use Livewire\Component;

/**
 * Pantalla "Feriados y cierres" (solo admin, Sprint 5 HU1).
 *
 * El admin cierra todo el negocio un día, varios días seguidos o unas horas de un día.
 * En esos horarios no se ofrecen turnos y la vidriera avisa "Cerrado".
 * Solo maneja los bloqueos del negocio (sin profesional); las ausencias de cada profesional van en el paso 2.
 */
class FeriadosYCierres extends Component
{
    /** Qué se cierra: un día completo, varios días seguidos o unas horas de un día. */
    public const TIPO_DIA = 'dia';

    public const TIPO_DIAS = 'dias';

    public const TIPO_HORAS = 'horas';

    public const TIPOS = [
        self::TIPO_DIA => 'Un día completo',
        self::TIPO_DIAS => 'Varios días seguidos',
        self::TIPO_HORAS => 'Unas horas de un día',
    ];

    public bool $mostrarFormulario = false;

    /** Id del cierre que se edita, o null si es uno nuevo. */
    public ?int $editandoId = null;

    public string $tipo = self::TIPO_DIA;

    public string $fechaDesde = '';

    public string $fechaHasta = '';

    public string $horaDesde = '';

    public string $horaHasta = '';

    public ?string $motivo = null;

    /**
     * Abre el formulario vacío, con valores de ejemplo para no arrancar de cero:
     * mañana, una semana si son varios días, y la mañana (9 a 13) si son unas horas.
     */
    public function nuevo(): void
    {
        $this->limpiarFormulario();

        $manana = CarbonImmutable::tomorrow();
        $this->fechaDesde = $manana->toDateString();
        $this->fechaHasta = $manana->addDays(7)->toDateString();
        $this->horaDesde = '09:00';
        $this->horaHasta = '13:00';

        $this->mostrarFormulario = true;
    }

    public function editar(int $id): void
    {
        $bloqueo = Bloqueo::delNegocio()->findOrFail($id);

        $this->limpiarFormulario();
        $this->editandoId = $bloqueo->id;
        $this->fechaDesde = $bloqueo->fecha_desde->toDateString();
        $this->fechaHasta = $bloqueo->fecha_hasta->toDateString();
        $this->motivo = $bloqueo->motivo;

        if ($bloqueo->esPorHoras()) {
            $this->tipo = self::TIPO_HORAS;
            $this->horaDesde = substr($bloqueo->hora_desde, 0, 5);
            $this->horaHasta = substr($bloqueo->hora_hasta, 0, 5);
        } else {
            $this->tipo = $bloqueo->fecha_desde->equalTo($bloqueo->fecha_hasta) ? self::TIPO_DIA : self::TIPO_DIAS;
        }

        $this->mostrarFormulario = true;
    }

    public function cancelar(): void
    {
        $this->limpiarFormulario();
    }

    protected function rules(): array
    {
        $reglas = [
            'tipo' => ['required', 'in:'.implode(',', array_keys(self::TIPOS))],
            // Al crear no se aceptan fechas pasadas; al editar sí (por si el cierre ya empezó).
            'fechaDesde' => ['required', 'date_format:Y-m-d', ...($this->editandoId ? [] : ['after_or_equal:today'])],
            'motivo' => ['nullable', 'string', 'max:100'],
        ];

        if ($this->tipo === self::TIPO_DIAS) {
            $reglas['fechaHasta'] = ['required', 'date_format:Y-m-d', 'after:fechaDesde',
                'before_or_equal:'.$this->limiteHasta()];
        }

        if ($this->tipo === self::TIPO_HORAS) {
            $reglas['horaDesde'] = ['required', 'date_format:H:i'];
            $reglas['horaHasta'] = ['required', 'date_format:H:i', 'after:horaDesde'];
        }

        return $reglas;
    }

    protected function messages(): array
    {
        return [
            'fechaDesde.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
            'fechaHasta.after' => 'La fecha de fin tiene que ser posterior a la de inicio.',
            'fechaHasta.before_or_equal' => 'Un cierre puede durar como mucho un año.',
            'horaHasta.after' => 'La hora de fin tiene que ser posterior a la de inicio.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'tipo' => 'qué cerrás',
            'fechaDesde' => $this->tipo === self::TIPO_DIAS ? 'desde' : 'la fecha',
            'fechaHasta' => 'hasta',
            'horaDesde' => 'desde qué hora',
            'horaHasta' => 'hasta qué hora',
            'motivo' => 'el motivo',
        ];
    }

    /** Último día permitido para "hasta": un año después de "desde". */
    private function limiteHasta(): string
    {
        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $this->fechaDesde)->addDays(Bloqueo::DIAS_MAXIMOS - 1)->toDateString();
        } catch (\Throwable) {
            return '9999-12-31'; // "desde" es inválido: ese error ya lo marca su propia regla.
        }
    }

    public function guardar(): void
    {
        $this->validate();

        $porHoras = $this->tipo === self::TIPO_HORAS;

        $datos = [
            'profesional_id' => null, // cierre de todo el negocio
            'fecha_desde' => $this->fechaDesde,
            'fecha_hasta' => $this->tipo === self::TIPO_DIAS ? $this->fechaHasta : $this->fechaDesde,
            'hora_desde' => $porHoras ? $this->horaDesde : null,
            'hora_hasta' => $porHoras ? $this->horaHasta : null,
            'motivo' => trim((string) $this->motivo) ?: null,
        ];

        if ($this->editandoId) {
            Bloqueo::delNegocio()->findOrFail($this->editandoId)->update($datos);
        } else {
            Bloqueo::create($datos);
        }

        $this->limpiarFormulario();
        $this->dispatch('cierre-guardado');
    }

    public function eliminar(int $id): void
    {
        Bloqueo::delNegocio()->findOrFail($id)->delete();

        if ($this->editandoId === $id) {
            $this->limpiarFormulario();
        }
    }

    private function limpiarFormulario(): void
    {
        $this->reset('mostrarFormulario', 'editandoId', 'tipo', 'fechaDesde', 'fechaHasta', 'horaDesde', 'horaHasta', 'motivo');
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.admin.feriados-y-cierres', [
            // Solo los que no terminaron: los pasados ya no cambian nada.
            'cierres' => Bloqueo::delNegocio()->vigentes()->ordenados()->get(),
            'hoy' => CarbonImmutable::today()->toDateString(),
        ]);
    }
}
