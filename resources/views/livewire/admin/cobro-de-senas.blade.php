{{-- Cobro de señas (Sprint 8, HU3; Sprint 9, HU2: datos para transferir, sin Mercado Pago). Mobile-first: una columna. --}}
@php
    use App\Models\Negocio;
    $claseSelect = 'mt-1 block w-full border-gray-300 focus:border-marca-500 focus:ring-marca-500 rounded-md shadow-sm';
    $conectado = $negocio->tieneDatosParaTransferir();
@endphp

<div class="space-y-6">
    {{-- 1. Datos para transferir (Sprint 9, HU2) --}}
    <form wire:submit="guardarDatos" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-marca-600">Paso 1 de 2</p>
            <h3 class="text-lg font-medium text-gray-900">¿A dónde te transfieren?</h3>
            <p class="text-sm text-gray-500">El cliente ve estos datos al reservar con seña. La plata va directo a tu cuenta: el turnero no cobra nada. Vos anotás lo que recibís.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="transferencia_alias" value="Alias" />
                <x-text-input id="transferencia_alias" type="text" wire:model="transferencia_alias" class="mt-1 block w-full" autocomplete="off" autocapitalize="none" placeholder="lola.peluqueria" maxlength="20" />
                <x-input-error :messages="$errors->get('transferencia_alias')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="transferencia_cbu" value="CBU o CVU" />
                <x-text-input id="transferencia_cbu" type="text" inputmode="numeric" wire:model="transferencia_cbu" class="mt-1 block w-full font-mono" autocomplete="off" placeholder="22 números" maxlength="30" />
                <x-input-error :messages="$errors->get('transferencia_cbu')" class="mt-2" />
            </div>
        </div>
        <p class="-mt-2 text-xs text-gray-500">Cargá al menos uno de los dos. Revisamos que el CBU/CVU esté bien copiado.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="transferencia_titular" value="Titular de la cuenta (opcional)" />
                <x-text-input id="transferencia_titular" type="text" wire:model="transferencia_titular" class="mt-1 block w-full" placeholder="Lola Pérez" maxlength="100" />
                <x-input-error :messages="$errors->get('transferencia_titular')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="transferencia_banco" value="Banco o billetera (opcional)" />
                <x-text-input id="transferencia_banco" type="text" wire:model="transferencia_banco" class="mt-1 block w-full" placeholder="Banco Nación, Ualá, Mercado Pago..." maxlength="60" />
                <x-input-error :messages="$errors->get('transferencia_banco')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="transferencia_instrucciones" value="Instrucciones para el cliente (opcional)" />
            <textarea id="transferencia_instrucciones" wire:model="transferencia_instrucciones" rows="2" maxlength="500"
                      class="{{ $claseSelect }}" placeholder="Ej.: mandá el comprobante por WhatsApp. También podés pagar en efectivo en el local."></textarea>
            <x-input-error :messages="$errors->get('transferencia_instrucciones')" class="mt-2" />
        </div>

        @if ($conectado)
            {{-- Vista previa con lo guardado --}}
            <div class="rounded-lg border border-dashed border-gray-300 p-3 text-sm text-gray-700 space-y-1">
                <p class="font-semibold text-gray-900">Así lo ve el cliente:</p>
                @if ($negocio->transferencia_alias)
                    <p>Alias: <span class="font-mono font-semibold">{{ $negocio->transferencia_alias }}</span></p>
                @endif
                @if ($negocio->transferencia_cbu)
                    <p>{{ \App\Support\Cbu::esCvu($negocio->transferencia_cbu) ? 'CVU' : 'CBU' }}: <span class="font-mono font-semibold break-all">{{ $negocio->transferencia_cbu }}</span></p>
                @endif
                @if ($negocio->transferencia_titular)
                    <p>Titular: {{ $negocio->transferencia_titular }}</p>
                @endif
                @if ($negocio->transferencia_banco)
                    <p>{{ $negocio->transferencia_banco }}</p>
                @endif
                @if ($negocio->transferencia_instrucciones)
                    <p class="text-gray-600 whitespace-pre-line">{{ $negocio->transferencia_instrucciones }}</p>
                @endif
            </div>
        @endif

        <div class="flex items-center gap-4">
            <x-primary-button wire:loading.attr="disabled" wire:target="guardarDatos">Guardar datos</x-primary-button>
            <p x-data="{ visible: false }"
               x-on:datos-guardados.window="visible = true; setTimeout(() => visible = false, 2000)"
               x-show="visible" x-transition style="display: none"
               class="text-sm text-gray-600">Guardado.</p>
        </div>
    </form>

    {{-- 2. Reglas de la seña --}}
    <form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-marca-600">Paso 2 de 2</p>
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
                <p class="mt-1 text-xs text-gray-500">Para cobrar seña, primero cargá y guardá tus datos para transferir (paso 1).</p>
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
                    <x-input-label for="sena_horas_para_pagar" value="Tiempo para mandar la seña" />
                    <select id="sena_horas_para_pagar" wire:model="sena_horas_para_pagar" class="{{ $claseSelect }}">
                        @foreach (Negocio::OPCIONES_HORAS_PARA_PAGAR as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Mientras tanto el horario queda reservado. Si se vence, te avisamos y vos decidís si cancelar el turno.</p>
                    <x-input-error :messages="$errors->get('sena_horas_para_pagar')" class="mt-2" />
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
            <x-primary-button wire:loading.attr="disabled" wire:target="guardar">Guardar</x-primary-button>
            <p x-data="{ visible: false }"
               x-on:senas-guardadas.window="visible = true; setTimeout(() => visible = false, 2000)"
               x-show="visible" x-transition style="display: none"
               class="text-sm text-gray-600">Guardado.</p>
        </div>
    </form>
</div>
