<?php

namespace App\Livewire\Admin;

use App\Models\Negocio;
use App\Models\Servicio;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Pantalla "Cobro de señas" (Sprint 8, HU3, solo admin).
 *
 * Sprint 9, paso 1: se quitó Mercado Pago. Quedan las reglas de la seña (sin seña, porcentaje
 * o monto fijo; devolución). La seña no se puede activar hasta cargar los datos para transferir
 * (alias o CBU/CVU), que llegan en el paso 2 (ver Negocio::tieneDatosParaTransferir()).
 */
class CobroDeSenas extends Component
{
    public string $sena_tipo = Negocio::SENA_NINGUNA;

    public int $sena_porcentaje = 30;

    /** Texto del campo (puede venir vacío o con punto de miles). */
    public string $sena_monto = '';

    public string $sena_devolucion = Negocio::DEVOLVER_A_TIEMPO;

    public function mount(): void
    {
        $negocio = Negocio::actual();

        $this->fill($negocio->only(['sena_tipo', 'sena_porcentaje', 'sena_devolucion']));
        $this->sena_monto = $negocio->sena_monto !== null ? (string) (int) $negocio->sena_monto : '';
    }

    protected function rules(): array
    {
        return [
            'sena_tipo' => ['required', Rule::in(array_keys(Negocio::OPCIONES_SENA_TIPO))],
            'sena_porcentaje' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_SENA_PORCENTAJE))],
            'sena_monto' => [Rule::requiredIf($this->sena_tipo === Negocio::SENA_FIJA), 'nullable', 'integer', 'min:100', 'max:10000000'],
            'sena_devolucion' => ['required', Rule::in(array_keys(Negocio::OPCIONES_DEVOLUCION))],
        ];
    }

    protected function messages(): array
    {
        return [
            'sena_monto.required' => 'Escribí el monto de la seña.',
            'sena_monto.integer' => 'Escribí el monto en pesos, sin puntos ni centavos (ej: 5000).',
            'sena_monto.min' => 'La seña tiene que ser de al menos $ 100.',
            'sena_monto.max' => 'El monto es demasiado alto.',
            '*.in' => 'Elegí una de las opciones de la lista.',
        ];
    }

    public function guardar(): void
    {
        // "5.000" o "$ 5000" -> "5000"
        $this->sena_monto = preg_replace('/[^0-9]/', '', $this->sena_monto) ?? '';
        $this->validate();

        $negocio = $this->negocio();

        if ($this->sena_tipo !== Negocio::SENA_NINGUNA && ! $negocio->tieneDatosParaTransferir()) {
            $this->addError('sena_tipo', 'Primero cargá tus datos para transferir (alias o CBU/CVU).');

            return;
        }

        $negocio->fill([
            'sena_tipo' => $this->sena_tipo,
            'sena_porcentaje' => $this->sena_porcentaje,
            'sena_monto' => $this->sena_monto !== '' ? (int) $this->sena_monto : null,
            'sena_devolucion' => $this->sena_devolucion,
        ])->save();

        $this->dispatch('senas-guardadas');
    }

    public function render()
    {
        // Leído de nuevo (no Negocio::actual(), que queda guardado en memoria durante el pedido).
        $negocio = Negocio::query()->first() ?? Negocio::actual();

        // Vista previa con los valores elegidos (sin guardar): seña de cada servicio con precio.
        $previa = (clone $negocio)->fill([
            'sena_tipo' => $this->sena_tipo,
            'sena_porcentaje' => $this->sena_porcentaje,
            'sena_monto' => preg_replace('/[^0-9]/', '', $this->sena_monto) ?: null,
        ]);

        return view('livewire.admin.cobro-de-senas', [
            'negocio' => $negocio,
            'ejemplos' => Servicio::ofrecidos()->ordenados()->whereNotNull('precio')->take(4)->get()
                ->map(fn (Servicio $s) => ['nombre' => $s->nombre, 'precio' => $s->precioTexto(), 'sena' => $previa->senaPara($s->precio)]),
            'sinPrecio' => Servicio::ofrecidos()->whereNull('precio')->count(),
        ]);
    }

    /** El negocio guardado (si todavía no existe la fila, se crea con el nombre de APP_NAME). */
    private function negocio(): Negocio
    {
        $negocio = Negocio::query()->firstOrNew();
        $negocio->nombre ??= config('app.name');

        return $negocio;
    }
}
