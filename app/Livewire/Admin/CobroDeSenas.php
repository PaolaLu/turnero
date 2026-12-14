<?php

namespace App\Livewire\Admin;

use App\Models\Negocio;
use App\Models\Servicio;
use App\Support\Cbu;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Pantalla "Cobro de señas" (Sprint 8, HU3; Sprint 9, HU2. Solo admin).
 *
 * Desde el Sprint 9 no hay Mercado Pago: el cliente transfiere la seña y el admin la registra.
 * 1) Datos para transferir: alias y/o CBU/CVU (al menos uno), titular, banco o billetera e
 *    instrucciones. Se validan el formato del alias y los dígitos verificadores del CBU/CVU.
 * 2) Reglas de la seña: sin seña, porcentaje o monto fijo; plazo para mandarla; devolución.
 *    La seña no se puede activar sin datos para transferir.
 */
class CobroDeSenas extends Component
{
    // 1. Datos para transferir
    public string $transferencia_alias = '';

    public string $transferencia_cbu = '';

    public string $transferencia_titular = '';

    public string $transferencia_banco = '';

    public string $transferencia_instrucciones = '';

    // 2. Reglas de la seña
    public string $sena_tipo = Negocio::SENA_NINGUNA;

    public int $sena_porcentaje = 30;

    /** Texto del campo (puede venir vacío o con punto de miles). */
    public string $sena_monto = '';

    public int $sena_horas_para_pagar = 24;

    public string $sena_devolucion = Negocio::DEVOLVER_A_TIEMPO;

    public function mount(): void
    {
        $negocio = Negocio::actual();

        $this->fill($negocio->only(['sena_tipo', 'sena_porcentaje', 'sena_horas_para_pagar', 'sena_devolucion']));
        $this->sena_monto = $negocio->sena_monto !== null ? (string) (int) $negocio->sena_monto : '';

        foreach (Negocio::DATOS_TRANSFERENCIA as $campo) {
            $this->{$campo} = (string) $negocio->{$campo};
        }
    }

    /** "Guardar datos" de la sección 1. */
    public function guardarDatos(): void
    {
        foreach (Negocio::DATOS_TRANSFERENCIA as $campo) {
            $this->{$campo} = trim($this->{$campo});
        }
        $this->transferencia_cbu = Cbu::limpiar($this->transferencia_cbu);

        $this->validate([
            // Alias de BCRA: de 6 a 20 caracteres, letras sin acentos, números, puntos y guiones.
            'transferencia_alias' => ['nullable', 'regex:/^[A-Za-z0-9.\-]{6,20}$/', 'required_without:transferencia_cbu'],
            'transferencia_cbu' => ['nullable', 'digits:22', function ($atributo, $valor, $falla) {
                if (! Cbu::esValido($valor)) {
                    $falla('El CBU/CVU no es válido: revisá que esté bien copiado.');
                }
            }],
            'transferencia_titular' => ['nullable', 'string', 'max:100'],
            'transferencia_banco' => ['nullable', 'string', 'max:60'],
            'transferencia_instrucciones' => ['nullable', 'string', 'max:500'],
        ], [
            'transferencia_alias.regex' => 'El alias tiene de 6 a 20 caracteres: letras sin acentos, números, puntos o guiones.',
            'transferencia_alias.required_without' => 'Cargá el alias o el CBU/CVU (al menos uno).',
            'transferencia_cbu.digits' => 'El CBU/CVU tiene 22 números.',
            'transferencia_titular.max' => 'El nombre del titular es demasiado largo (máximo 100 letras).',
            'transferencia_banco.max' => 'El nombre del banco es demasiado largo (máximo 60 letras).',
            'transferencia_instrucciones.max' => 'Las instrucciones son demasiado largas (máximo 500 letras).',
        ]);

        $datos = collect(Negocio::DATOS_TRANSFERENCIA)->mapWithKeys(fn ($campo) => [$campo => $this->{$campo} !== '' ? $this->{$campo} : null]);
        $this->negocio()->fill($datos->all())->save();

        $this->dispatch('datos-guardados');
    }

    protected function rules(): array
    {
        return [
            'sena_tipo' => ['required', Rule::in(array_keys(Negocio::OPCIONES_SENA_TIPO))],
            'sena_porcentaje' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_SENA_PORCENTAJE))],
            'sena_monto' => [Rule::requiredIf($this->sena_tipo === Negocio::SENA_FIJA), 'nullable', 'integer', 'min:100', 'max:10000000'],
            'sena_horas_para_pagar' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_HORAS_PARA_PAGAR))],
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

    /** "Guardar" de la sección 2. */
    public function guardar(): void
    {
        // "5.000" o "$ 5000" -> "5000"
        $this->sena_monto = preg_replace('/[^0-9]/', '', $this->sena_monto) ?? '';
        $this->validate();

        $negocio = $this->negocio();

        if ($this->sena_tipo !== Negocio::SENA_NINGUNA && ! $negocio->tieneDatosParaTransferir()) {
            $this->addError('sena_tipo', 'Primero cargá tus datos para transferir (alias o CBU/CVU) y tocá "Guardar datos".');

            return;
        }

        $negocio->fill([
            'sena_tipo' => $this->sena_tipo,
            'sena_porcentaje' => $this->sena_porcentaje,
            'sena_monto' => $this->sena_monto !== '' ? (int) $this->sena_monto : null,
            'sena_horas_para_pagar' => $this->sena_horas_para_pagar,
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
