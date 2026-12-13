<?php

namespace App\Livewire\Admin;

use App\Exceptions\MercadoPagoError;
use App\Models\Negocio;
use App\Models\Servicio;
use App\Services\MercadoPago;
use App\Services\PagoDeSena;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Pantalla "Cobro de señas" (Sprint 8, HU3, solo admin).
 *
 * 1) Conectar Mercado Pago: se pega el Access Token, se prueba contra Mercado Pago y,
 *    si responde bien, se guarda cifrado. El token guardado nunca vuelve al navegador.
 * 2) Reglas de la seña: sin seña, porcentaje o monto fijo; tiempo para pagar; devolución.
 *    La seña no se puede activar sin Mercado Pago conectado.
 */
class CobroDeSenas extends Component
{
    /** Lo que pega el admin. Se vacía después de guardar. */
    public string $accessToken = '';

    public ?string $errorConexion = null;

    public ?string $avisoConexion = null;

    /** Clave secreta de las notificaciones (Sprint 8, HU5). Se vacía después de guardar. */
    public string $claveWebhook = '';

    public string $sena_tipo = Negocio::SENA_NINGUNA;

    public int $sena_porcentaje = 30;

    /** Texto del campo (puede venir vacío o con punto de miles). */
    public string $sena_monto = '';

    public int $sena_minutos_para_pagar = 15;

    public string $sena_devolucion = Negocio::DEVOLVER_A_TIEMPO;

    public function mount(): void
    {
        $negocio = Negocio::actual();

        $this->fill($negocio->only(['sena_tipo', 'sena_porcentaje', 'sena_minutos_para_pagar', 'sena_devolucion']));
        $this->sena_monto = $negocio->sena_monto !== null ? (string) (int) $negocio->sena_monto : '';
    }

    /** "Probar y guardar": consulta la cuenta en Mercado Pago y, si anda, guarda el token. */
    public function conectar(): void
    {
        $this->reset('errorConexion', 'avisoConexion');
        $token = trim($this->accessToken);

        if ($token === '') {
            $this->errorConexion = 'Pegá el Access Token.';

            return;
        }

        try {
            $cuenta = MercadoPago::conToken($token)->cuenta();
        } catch (MercadoPagoError $e) {
            $this->errorConexion = $e->getMessage();

            return;
        }

        $this->negocio()->fill([
            'mp_access_token' => $token,
            'mp_cuenta' => $cuenta['nombre'].($cuenta['email'] ? " ({$cuenta['email']})" : ''),
            'mp_cuenta_prueba' => $cuenta['prueba'],
            'mp_verificado_at' => now(),
        ])->save();

        $this->accessToken = '';
        $this->avisoConexion = 'Listo, Mercado Pago quedó conectado con la cuenta de '.$cuenta['nombre'].'.';

        if ($cuenta['pais'] && $cuenta['pais'] !== 'MLA') {
            $this->avisoConexion .= ' Ojo: la cuenta no es de Argentina ('.$cuenta['pais'].').';
        }
    }

    /** Vuelve a consultar con el token guardado (por si se venció o lo cambiaron en Mercado Pago). */
    public function probarDeNuevo(): void
    {
        $this->reset('errorConexion', 'avisoConexion');
        $negocio = $this->negocio();

        try {
            $cuenta = MercadoPago::conToken($negocio->mp_access_token)->cuenta();
        } catch (MercadoPagoError $e) {
            $this->errorConexion = $e->getMessage();

            return;
        }

        $negocio->update(['mp_verificado_at' => now(), 'mp_cuenta_prueba' => $cuenta['prueba']]);
        $this->avisoConexion = 'La conexión con Mercado Pago anda bien.';
    }

    /** Guarda (o borra, si viene vacía) la clave secreta para verificar los avisos de Mercado Pago. */
    public function guardarClaveWebhook(): void
    {
        $clave = trim($this->claveWebhook);
        $this->negocio()->fill(['mp_webhook_secret' => $clave !== '' ? $clave : null])->save();
        $this->claveWebhook = '';
        $this->reset('errorConexion');
        $this->avisoConexion = $clave !== ''
            ? 'Guardamos la clave secreta: los avisos de Mercado Pago se van a verificar con ella.'
            : 'Borramos la clave secreta de los avisos.';
    }

    /** Quita las credenciales y apaga la seña (los turnos nuevos no piden pago). */
    public function desconectar(): void
    {
        $this->negocio()->fill([
            'mp_access_token' => null, 'mp_webhook_secret' => null, 'mp_cuenta' => null, 'mp_cuenta_prueba' => false, 'mp_verificado_at' => null,
            'sena_tipo' => Negocio::SENA_NINGUNA,
        ])->save();

        $this->sena_tipo = Negocio::SENA_NINGUNA;
        $this->reset('errorConexion');
        $this->avisoConexion = 'Quitamos las credenciales. Ya no se cobra seña al reservar.';
    }

    protected function rules(): array
    {
        return [
            'sena_tipo' => ['required', Rule::in(array_keys(Negocio::OPCIONES_SENA_TIPO))],
            'sena_porcentaje' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_SENA_PORCENTAJE))],
            'sena_monto' => [Rule::requiredIf($this->sena_tipo === Negocio::SENA_FIJA), 'nullable', 'integer', 'min:100', 'max:10000000'],
            'sena_minutos_para_pagar' => ['required', 'integer', Rule::in(array_keys(Negocio::OPCIONES_MINUTOS_PARA_PAGAR))],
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

        if ($this->sena_tipo !== Negocio::SENA_NINGUNA && ! $negocio->mercadoPagoConectado()) {
            $this->addError('sena_tipo', 'Primero conectá Mercado Pago (paso 1 de esta pantalla).');

            return;
        }

        $negocio->fill([
            'sena_tipo' => $this->sena_tipo,
            'sena_porcentaje' => $this->sena_porcentaje,
            'sena_monto' => $this->sena_monto !== '' ? (int) $this->sena_monto : null,
            'sena_minutos_para_pagar' => $this->sena_minutos_para_pagar,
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
            'urlDeAvisos' => route('mercadopago.avisos'),
            'avisosPublicos' => PagoDeSena::urlDeAvisos() !== null,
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
