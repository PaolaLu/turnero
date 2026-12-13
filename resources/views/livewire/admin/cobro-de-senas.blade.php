{{-- Cobro de señas (Sprint 8, HU3; Sprint 9: sin Mercado Pago, se cobra a mano). Mobile-first: una columna. --}}
@php
    use App\Models\Negocio;
    $claseSelect = 'mt-1 block w-full border-gray-300 focus:border-marca-500 focus:ring-marca-500 rounded-md shadow-sm';
    $conectado = $negocio->tieneDatosParaTransferir();
@endphp

<div class="space-y-6">
    {{-- Sprint 9, paso 1: Mercado Pago se quitó. Los datos para transferir llegan en el paso 2. --}}
    <section class="rounded-lg bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900 space-y-1" role="status">
        <p class="font-semibold">Las señas ahora se cobran a mano</p>
        <p>El cliente te va a pagar por transferencia, depósito o en efectivo, y vos anotás lo que recibiste. Para pedir seña, primero vas a cargar acá tus datos para transferir (alias o CBU/CVU).</p>
    </section>

    {{-- 2. Reglas de la seña --}}
    <form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
        <div>
            <h3 class="text-lg font-medium text-gray-900">¿Cuánto cobrás de seña?</h3>
            <p class="text-sm text-gray-500">El cliente te la paga por transferencia o depósito. El resto lo paga en el local.</p>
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
                <p class="mt-1 text-xs text-gray-500">Para cobrar seña, primero cargá tus datos para transferir.</p>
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
