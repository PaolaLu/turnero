{{-- Cobro de señas con Mercado Pago (Sprint 8, HU3). Mobile-first: una columna. --}}
@php
    use App\Models\Negocio;
    $claseSelect = 'mt-1 block w-full border-gray-300 focus:border-marca-500 focus:ring-marca-500 rounded-md shadow-sm';
    $conectado = $negocio->mercadoPagoConectado();
@endphp

<div class="space-y-6">
    {{-- 1. Conectar Mercado Pago --}}
    <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-marca-600">Paso 1 de 2</p>
            <h3 class="text-lg font-medium text-gray-900">Conectá tu cuenta de Mercado Pago</h3>
            <p class="text-sm text-gray-500">La plata de las señas va directo a tu cuenta. Mercado Pago te cobra su comisión por cada pago; el turnero no cobra nada.</p>
        </div>

        @if ($avisoConexion)
            <p class="rounded-lg bg-green-50 border border-green-200 p-3 text-sm text-green-800" role="status">{{ $avisoConexion }}</p>
        @endif
        @if ($errorConexion)
            <p class="rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-800" role="alert">{{ $errorConexion }}</p>
        @endif

        @if ($conectado)
            <div class="rounded-lg border border-gray-200 p-4 space-y-2">
                <p class="flex items-center gap-2 font-semibold text-green-800"><x-icono nombre="check-circle" class="h-5 w-5" /> Conectado</p>
                <p class="text-sm text-gray-700">Cuenta: {{ $negocio->mp_cuenta }}</p>
                @if ($negocio->mp_cuenta_prueba)
                    <p class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">
                        <x-icono nombre="exclamation-triangle" class="h-4 w-4" /> Cuenta de prueba: los pagos no son reales
                    </p>
                @endif
                <p class="text-xs text-gray-500">Última prueba: {{ $negocio->mp_verificado_at->format('j/n/Y H:i') }}</p>
                <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1">
                    <button type="button" wire:click="probarDeNuevo" class="inline-flex items-center gap-1 text-sm font-semibold text-marca-600 hover:text-marca-800"><x-icono nombre="arrow-path" class="h-4 w-4" /> Probar la conexión</button>
                    <button type="button" wire:click="desconectar" wire:confirm="¿Quitar las credenciales? Se deja de cobrar seña al reservar."
                            class="inline-flex items-center gap-1 text-sm font-medium text-red-600 hover:text-red-800"><x-icono nombre="trash" class="h-4 w-4" /> Quitar credenciales</button>
                </div>
            </div>
        @endif

        @if (config('turnero.mp_simulado'))
            <p class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">Modo de prueba activado (TURNERO_MP_SIMULADO): escribí <strong>SIMULADO</strong> como Access Token para probar las señas sin Mercado Pago.</p>
        @endif

        <form wire:submit="conectar" class="space-y-2">
            <x-input-label for="accessToken" :value="$conectado ? 'Cambiar por otro Access Token' : 'Access Token'" />
            <x-text-input id="accessToken" type="password" wire:model="accessToken" class="block w-full font-mono" autocomplete="off" placeholder="APP_USR-..." />
            <p class="text-xs text-gray-500">Se guarda cifrado y no se vuelve a mostrar. No lo compartas con nadie.</p>
            <x-primary-button wire:loading.attr="disabled" wire:target="conectar">Probar y guardar</x-primary-button>
        </form>

        {{-- Sprint 8, HU5: avisos de pago (webhook) --}}
        @if ($conectado)
            <details class="rounded-lg bg-gray-50 p-3 text-sm text-gray-700">
                <summary class="cursor-pointer font-semibold text-gray-900">Avisos automáticos de pago (opcional)</summary>
                <div class="mt-2 space-y-2">
                    <p>El turnero ya le pide a Mercado Pago que avise cada pago a esta dirección, así el turno se confirma aunque el cliente cierre el navegador:</p>
                    <p class="font-mono text-xs break-all bg-white rounded p-2 border">{{ $urlDeAvisos }}</p>
                    @unless ($avisosPublicos)
                        <p class="text-amber-800">Este sitio no es público todavía (por ejemplo, turnero.test): los avisos van a funcionar cuando esté en el hosting con https. Mientras tanto se confirma al volver de Mercado Pago o con la revisión automática de cada minuto.</p>
                    @endunless
                    <p>Para más seguridad, en Mercado Pago Developers entrá a tu aplicación, <strong>Webhooks</strong>, <strong>Configurar notificaciones</strong>, pegá esa dirección, marcá <strong>Pagos</strong> y guardá. Copiá la <strong>clave secreta</strong> y pegala acá:</p>
                    <form wire:submit="guardarClaveWebhook" class="flex flex-col sm:flex-row gap-2">
                        <x-text-input type="password" wire:model="claveWebhook" class="block w-full font-mono" autocomplete="off" placeholder="{{ $negocio->mp_webhook_secret ? 'Clave guardada (dejá vacío y guardá para borrarla)' : 'Clave secreta' }}" />
                        <x-secondary-button type="submit">Guardar clave</x-secondary-button>
                    </form>
                    @if ($negocio->mp_webhook_secret)
                        <p class="flex items-center gap-1 text-green-800"><x-icono nombre="check-circle" class="h-4 w-4" /> Los avisos se verifican con la clave secreta.</p>
                    @endif
                </div>
            </details>
        @endif

        {{-- Guía para sacar las credenciales --}}
        <details class="rounded-lg bg-gray-50 p-3 text-sm text-gray-700">
            <summary class="cursor-pointer font-semibold text-gray-900">¿Dónde consigo el Access Token?</summary>
            <ol class="mt-2 list-decimal space-y-1 pl-5">
                <li>Entrá a <a href="https://www.mercadopago.com.ar/developers/panel/app" target="_blank" rel="noopener" class="text-marca-600 hover:underline">Mercado Pago Developers</a> con la cuenta de Mercado Pago del negocio.</li>
                <li>Tocá <strong>Crear aplicación</strong>. Ponele un nombre (por ejemplo, el de tu negocio), elegí <strong>Pagos online</strong> y después <strong>Checkout Pro</strong>, y confirmá.</li>
                <li>Dentro de la aplicación, en el menú de la izquierda, entrá a <strong>Credenciales de producción</strong>. Si te pide completar datos del negocio, completalos y activá las credenciales.</li>
                <li>Copiá el <strong>Access Token</strong> (empieza con <code>APP_USR-</code>) y pegalo arriba.</li>
                <li>Para probar sin plata real, usá las <strong>Credenciales de prueba</strong> de la misma aplicación. Cuando todo ande, cambialas por las de producción.</li>
            </ol>
        </details>
    </section>

    {{-- 2. Reglas de la seña --}}
    <form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-marca-600">Paso 2 de 2</p>
            <h3 class="text-lg font-medium text-gray-900">¿Cuánto cobrás de seña?</h3>
            <p class="text-sm text-gray-500">El cliente la paga con Mercado Pago al reservar. El resto lo paga en el local.</p>
        </div>

        <fieldset>
            <legend class="block font-medium text-sm text-gray-700">Seña</legend>
            <div class="mt-2 space-y-2">
                @foreach (Negocio::OPCIONES_SENA_TIPO as $valor => $texto)
                    <label class="flex items-start gap-2">
                        <input type="radio" name="sena_tipo" value="{{ $valor }}" wire:model.live="sena_tipo"
                               @disabled(! $conectado && $valor !== Negocio::SENA_NINGUNA)
                               class="mt-0.5 border-gray-300 text-marca-600 focus:ring-marca-500 disabled:opacity-40">
                        <span @class(['text-sm', 'text-gray-700' => $conectado || $valor === Negocio::SENA_NINGUNA, 'text-gray-400' => ! $conectado && $valor !== Negocio::SENA_NINGUNA])>{{ $texto }}</span>
                    </label>
                @endforeach
            </div>
            @unless ($conectado)
                <p class="mt-1 text-xs text-gray-500">Para cobrar seña, primero conectá Mercado Pago.</p>
            @endunless
            <x-input-error :messages="$errors->get('sena_tipo')" class="mt-2" />
        </fieldset>

        @if ($sena_tipo !== Negocio::SENA_NINGUNA)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @if ($sena_tipo === Negocio::SENA_PORCENTAJE)
                    <div>
                        <x-input-label for="sena_porcentaje" value="Porcentaje del precio" />
                        <select id="sena_porcentaje" wire:model.live="sena_porcentaje" class="{{ $claseSelect }}">
                            @foreach (Negocio::OPCIONES_SENA_PORCENTAJE as $valor => $texto)
                                <option value="{{ $valor }}">{{ $texto }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('sena_porcentaje')" class="mt-2" />
                    </div>
                @else
                    <div>
                        <x-input-label for="sena_monto" value="Monto de la seña ($)" />
                        <x-text-input id="sena_monto" type="text" inputmode="numeric" wire:model.live.debounce.500ms="sena_monto" class="mt-1 block w-full" placeholder="5000" />
                        <p class="mt-1 text-xs text-gray-500">Si un servicio cuesta menos, se cobra el precio del servicio.</p>
                        <x-input-error :messages="$errors->get('sena_monto')" class="mt-2" />
                    </div>
                @endif

                <div>
                    <x-input-label for="sena_minutos_para_pagar" value="Tiempo para pagar" />
                    <select id="sena_minutos_para_pagar" wire:model="sena_minutos_para_pagar" class="{{ $claseSelect }}">
                        @foreach (Negocio::OPCIONES_MINUTOS_PARA_PAGAR as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Mientras tanto el horario queda reservado. Si no paga, se libera solo.</p>
                </div>
            </div>

            @if ($ejemplos->isNotEmpty())
                <div class="rounded-lg bg-marca-50 p-3 text-sm text-marca-900">
                    <p class="font-semibold">Así queda:</p>
                    <ul class="mt-1 space-y-0.5">
                        @foreach ($ejemplos as $ejemplo)
                            <li>{{ $ejemplo['nombre'] }} ({{ $ejemplo['precio'] }}): seña {{ $ejemplo['sena'] ? \App\Models\Servicio::formatearPrecio($ejemplo['sena']) : '—' }}</li>
                        @endforeach
                    </ul>
                    @if ($sinPrecio > 0)
                        <p class="mt-1 text-xs">Los servicios sin precio no piden seña.</p>
                    @endif
                </div>
            @endif

            <fieldset>
                <legend class="block font-medium text-sm text-gray-700">Si el cliente cancela</legend>
                <div class="mt-2 space-y-2">
                    @foreach (Negocio::OPCIONES_DEVOLUCION as $valor => $texto)
                        <label class="flex items-start gap-2">
                            <input type="radio" name="sena_devolucion" value="{{ $valor }}" wire:model="sena_devolucion"
                                   class="mt-0.5 border-gray-300 text-marca-600 focus:ring-marca-500">
                            <span class="text-sm text-gray-700">{{ $texto }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-gray-500">El plazo para cancelar está en Mi negocio, Reglas de reserva ({{ $negocio->horas_para_cancelar }} {{ $negocio->horas_para_cancelar === 1 ? 'hora' : 'horas' }} antes).</p>
            </fieldset>
        @endif

        <div class="flex items-center gap-4">
            <x-primary-button wire:loading.attr="disabled">Guardar</x-primary-button>
            <p x-data="{ visible: false }"
               x-on:senas-guardadas.window="visible = true; setTimeout(() => visible = false, 2000)"
               x-show="visible" x-transition style="display: none"
               class="text-sm text-gray-600">Guardado.</p>
        </div>
    </form>
</div>
