<?php

namespace App\Livewire\Concerns;

use App\Models\Bloqueo;
use App\Models\Turno;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Formulario compartido para cargar bloqueos de agenda (Sprint 5):
 * "Feriados y cierres" del negocio (HU1) y "Ausencias" de un profesional (HU2).
 *
 * Se puede bloquear un día completo, varios días seguidos o unas horas de un día.
 * Cada pantalla dice qué bloqueos puede tocar (bloqueosEditables) y para quién guarda (profesionalParaGuardar).
 */
trait EditaBloqueos
{
    public bool $mostrarFormulario = false;

    /** Id del bloqueo que se edita, o null si es uno nuevo. */
    public ?int $editandoId = null;

    public string $tipo = Bloqueo::TIPO_DIA;

    public string $fechaDesde = '';

    public string $fechaHasta = '';

    public string $horaDesde = '';

    public string $horaHasta = '';

    public ?string $motivo = null;

    /** Mensaje para mostrar arriba de la lista (turnos afectados, cancelaciones). */
    public ?string $aviso = null;

    /** Bloqueos que esta pantalla puede ver, editar y eliminar. */
    abstract protected function bloqueosEditables(): Builder;

    /** profesional_id que se guarda (null = todo el negocio). */
    abstract protected function profesionalParaGuardar(): ?int;

    /** ¿Puede cancelar turnos afectados? Solo el admin (el profesional no cambia turnos). */
    protected function puedeCancelarTurnos(): bool
    {
        return auth()->user()->isAdmin();
    }

    /** Reglas extra de la pantalla (por ejemplo, elegir profesional). */
    protected function reglasExtra(): array
    {
        return [];
    }

    /** Al editar, carga los campos extra de la pantalla. */
    protected function cargarExtra(Bloqueo $bloqueo): void {}

    /**
     * Abre el formulario con valores de ejemplo para no arrancar de cero:
     * mañana, una semana si son varios días, y la mañana (9 a 13) si son unas horas.
     */
    public function nuevo(): void
    {
        $this->limpiarFormulario();
        $this->aviso = null;

        $manana = CarbonImmutable::tomorrow();
        $this->fechaDesde = $manana->toDateString();
        $this->fechaHasta = $manana->addDays(7)->toDateString();
        $this->horaDesde = '09:00';
        $this->horaHasta = '13:00';

        $this->mostrarFormulario = true;
    }

    public function editar(int $id): void
    {
        $bloqueo = $this->bloqueosEditables()->findOrFail($id);

        $this->limpiarFormulario();
        $this->editandoId = $bloqueo->id;
        $this->fechaDesde = $bloqueo->fecha_desde->toDateString();
        $this->fechaHasta = $bloqueo->fecha_hasta->toDateString();
        $this->motivo = $bloqueo->motivo;

        if ($bloqueo->esPorHoras()) {
            $this->tipo = Bloqueo::TIPO_HORAS;
            $this->horaDesde = substr($bloqueo->hora_desde, 0, 5);
            $this->horaHasta = substr($bloqueo->hora_hasta, 0, 5);
        } else {
            $this->tipo = $bloqueo->fecha_desde->equalTo($bloqueo->fecha_hasta) ? Bloqueo::TIPO_DIA : Bloqueo::TIPO_DIAS;
        }

        $this->cargarExtra($bloqueo);
        $this->mostrarFormulario = true;
    }

    public function cancelar(): void
    {
        $this->limpiarFormulario();
    }

    protected function rules(): array
    {
        $reglas = [
            'tipo' => ['required', 'in:'.implode(',', array_keys(Bloqueo::TIPOS))],
            // Al crear no se aceptan fechas pasadas; al editar sí (por si ya empezó).
            'fechaDesde' => ['required', 'date_format:Y-m-d', ...($this->editandoId ? [] : ['after_or_equal:today'])],
            'motivo' => ['nullable', 'string', 'max:100'],
        ];

        if ($this->tipo === Bloqueo::TIPO_DIAS) {
            $reglas['fechaHasta'] = ['required', 'date_format:Y-m-d', 'after:fechaDesde',
                'before_or_equal:'.$this->limiteHasta()];
        }

        if ($this->tipo === Bloqueo::TIPO_HORAS) {
            $reglas['horaDesde'] = ['required', 'date_format:H:i'];
            $reglas['horaHasta'] = ['required', 'date_format:H:i', 'after:horaDesde'];
        }

        return $reglas + $this->reglasExtra();
    }

    protected function messages(): array
    {
        return [
            'fechaDesde.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
            'fechaHasta.after' => 'La fecha de fin tiene que ser posterior a la de inicio.',
            'fechaHasta.before_or_equal' => 'Puede durar como mucho un año.',
            'horaHasta.after' => 'La hora de fin tiene que ser posterior a la de inicio.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'tipo' => 'qué bloqueás',
            'fechaDesde' => $this->tipo === Bloqueo::TIPO_DIAS ? 'desde' : 'la fecha',
            'fechaHasta' => 'hasta',
            'horaDesde' => 'desde qué hora',
            'horaHasta' => 'hasta qué hora',
            'motivo' => 'el motivo',
            'profesionalId' => 'el profesional',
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

        $porHoras = $this->tipo === Bloqueo::TIPO_HORAS;

        $datos = [
            'profesional_id' => $this->profesionalParaGuardar(),
            'fecha_desde' => $this->fechaDesde,
            'fecha_hasta' => $this->tipo === Bloqueo::TIPO_DIAS ? $this->fechaHasta : $this->fechaDesde,
            'hora_desde' => $porHoras ? $this->horaDesde : null,
            'hora_hasta' => $porHoras ? $this->horaHasta : null,
            'motivo' => trim((string) $this->motivo) ?: null,
        ];

        if ($this->editandoId) {
            $bloqueo = $this->bloqueosEditables()->findOrFail($this->editandoId);
            $bloqueo->update($datos);
        } else {
            $bloqueo = Bloqueo::create($datos);
        }

        $this->limpiarFormulario();
        $this->dispatch('bloqueo-guardado');

        // HU3: si ya había turnos reservados en ese horario, se avisa (no se cancelan solos).
        $afectados = $bloqueo->turnosAfectados()->count();
        if ($afectados > 0) {
            $this->aviso = ($afectados === 1 ? 'Ojo: hay 1 turno reservado' : "Ojo: hay {$afectados} turnos reservados")
                .' en ese horario. '.($this->puedeCancelarTurnos()
                    ? ($afectados === 1 ? 'Revisalo abajo y cancelalo si hace falta: el cliente recibe un email.'
                        : 'Revisalos abajo y cancelalos si hace falta: cada cliente recibe un email.')
                    : ($afectados === 1 ? 'Avisale al negocio para que lo cancele o lo reprograme.'
                        : 'Avisale al negocio para que los cancele o los reprograme.'));
        }
    }

    public function eliminar(int $id): void
    {
        $this->bloqueosEditables()->findOrFail($id)->delete();

        if ($this->editandoId === $id) {
            $this->limpiarFormulario();
        }
    }

    /**
     * HU3: cancela un turno que cae en un bloqueo de esta pantalla y le manda el email al cliente.
     * Solo el admin, y solo turnos que de verdad están afectados (no cualquier turno por id).
     */
    public function cancelarTurnoAfectado(int $bloqueoId, int $turnoId): void
    {
        $turno = $this->afectadosDe($bloqueoId)->firstWhere('id', $turnoId);

        if ($turno) {
            $turno->cancelar(Turno::CANCELADO_POR_NEGOCIO);
            $this->aviso = 'Turno cancelado. Le avisamos al cliente por email.';
        }
    }

    /** HU3: cancela todos los turnos afectados por un bloqueo y avisa a cada cliente. */
    public function cancelarTodosLosAfectados(int $bloqueoId): void
    {
        $turnos = $this->afectadosDe($bloqueoId);
        $turnos->each->cancelar(Turno::CANCELADO_POR_NEGOCIO);

        if ($turnos->isNotEmpty()) {
            $this->aviso = $turnos->count() === 1
                ? 'Turno cancelado. Le avisamos al cliente por email.'
                : "{$turnos->count()} turnos cancelados. Les avisamos a los clientes por email.";
        }
    }

    /** Turnos afectados por un bloqueo de esta pantalla (vacío si no puede cancelar). */
    private function afectadosDe(int $bloqueoId)
    {
        if (! $this->puedeCancelarTurnos()) {
            return collect();
        }

        return $this->bloqueosEditables()->findOrFail($bloqueoId)->turnosAfectados();
    }

    protected function limpiarFormulario(): void
    {
        $this->reset('mostrarFormulario', 'editandoId', 'tipo', 'fechaDesde', 'fechaHasta', 'horaDesde', 'horaHasta', 'motivo');
        $this->resetValidation();
    }
}
