<?php

namespace App\Livewire\Admin;

use App\Models\Negocio;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Sección "Reglas de reserva" de "Mi negocio" (solo admin, Sprint 3 HU1).
 *
 * Cada regla se elige de una lista cerrada de opciones (constantes OPCIONES_* de Negocio).
 * Tiene su propio botón Guardar, aparte de los datos y horarios del negocio.
 */
class ReglasReserva extends Component
{
    public int $intervalo_minutos = 15;

    public int $anticipacion_minima_horas = 2;

    public int $dias_maximos = 30;

    public bool $cliente_puede_cancelar = true;

    public int $horas_para_cancelar = 24;

    public string $eleccion_profesional = Negocio::ELEGIR_O_CUALQUIERA;

    public string $confirmacion = Negocio::CONFIRMACION_AUTOMATICA;

    public int $turnos_futuros_maximo = 3;

    public int $horas_recordatorio = 24;

    public string $avisos_negocio = Negocio::AVISAR_AMBOS;

    public int $reprogramaciones_cliente = 2;

    /** Sprint 8, HU2: el cliente se puede anotar en la lista de espera de un día completo. */
    public bool $lista_de_espera = true;

    public function mount(): void
    {
        $this->fill(Negocio::actual()->only(Negocio::REGLAS));
    }

    protected function rules(): array
    {
        return [
            'intervalo_minutos' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_INTERVALO))],
            'anticipacion_minima_horas' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_ANTICIPACION))],
            'dias_maximos' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_DIAS_MAXIMOS))],
            'cliente_puede_cancelar' => ['boolean'],
            'horas_para_cancelar' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_HORAS_CANCELAR))],
            'eleccion_profesional' => ['required', Rule::in(array_keys(Negocio::OPCIONES_ELECCION_PROFESIONAL))],
            'confirmacion' => ['required', Rule::in(array_keys(Negocio::OPCIONES_CONFIRMACION))],
            'turnos_futuros_maximo' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_TURNOS_FUTUROS))],
            'horas_recordatorio' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_RECORDATORIO))],
            'avisos_negocio' => ['required', Rule::in(array_keys(Negocio::OPCIONES_AVISOS_NEGOCIO))],
            'reprogramaciones_cliente' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_REPROGRAMACIONES))],
            'lista_de_espera' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        // Solo puede fallar si alguien manda un valor que no está en la lista (formulario manipulado).
        return ['*.in' => 'Elegí una de las opciones de la lista.'];
    }

    public function guardar(): void
    {
        $this->validate();

        // Si todavía no se guardaron los datos del negocio, se crea la fila con el nombre de APP_NAME.
        $negocio = Negocio::query()->firstOrNew();
        $negocio->nombre ??= config('app.name');
        $negocio->fill($this->only(Negocio::REGLAS));
        $negocio->save();

        $this->dispatch('reglas-guardadas');
    }

    public function render()
    {
        return view('livewire.admin.reglas-reserva');
    }
}
