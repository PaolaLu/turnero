{{-- Sección "Reglas de reserva" de "Mi negocio". Cada regla se elige de una lista de opciones. --}}
@php
    // Una fila por regla con lista desplegable: [propiedad, título, ayuda, opciones]
    $listas = [
        ['intervalo_minutos', 'Horarios ofrecidos cada', 'Ej: cada 15 minutos ofrece 9:00, 9:15, 9:30...', \App\Models\Negocio::OPCIONES_INTERVALO],
        ['anticipacion_minima_horas', 'Anticipación mínima', 'Cuánto antes del turno se puede reservar como mínimo.', \App\Models\Negocio::OPCIONES_ANTICIPACION],
        ['dias_maximos', 'Se puede reservar hasta', 'Cuántos días hacia adelante muestra la agenda.', \App\Models\Negocio::OPCIONES_DIAS_MAXIMOS],
        ['turnos_futuros_maximo', 'Turnos futuros por cliente', 'Cuántos turnos pendientes puede tener cada cliente a la vez.', \App\Models\Negocio::OPCIONES_TURNOS_FUTUROS],
        ['reprogramaciones_cliente', 'Cambios de día u hora por el cliente', 'Cuántas veces puede cambiar cada turno desde "Mis turnos", con el mismo plazo que para cancelar.', \App\Models\Negocio::OPCIONES_REPROGRAMACIONES],
        ['horas_recordatorio', 'Recordatorio por email', 'Cuánto antes del turno le llega un email al cliente para recordárselo.', \App\Models\Negocio::OPCIONES_RECORDATORIO],
    ];
    $claseSelect = 'mt-1 block w-full border-gray-300 focus:border-marca-500 focus:ring-marca-500 rounded-md shadow-sm';
@endphp

<form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
    <div>
        <h3 class="text-lg font-medium text-gray-900">Reglas de reserva</h3>
        <p class="text-sm text-gray-500">Cómo reservan y cancelan turnos tus clientes. Vienen con valores recomendados; cambialos cuando quieras.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach ($listas as [$campo, $titulo, $ayuda, $opciones])
            <div>
                <x-input-label :for="$campo" :value="$titulo" />
                <select id="{{ $campo }}" wire:model="{{ $campo }}" class="{{ $claseSelect }}">
                    @foreach ($opciones as $valor => $texto)
                        <option value="{{ $valor }}">{{ $texto }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">{{ $ayuda }}</p>
                <x-input-error :messages="$errors->get($campo)" class="mt-2" />
            </div>
        @endforeach
    </div>

    {{-- Cancelación por el cliente: sí/no y, si puede, hasta cuántas horas antes --}}
    <div class="space-y-2">
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" id="cliente_puede_cancelar" wire:model.live="cliente_puede_cancelar"
                   class="rounded border-gray-300 text-marca-600 shadow-sm focus:ring-marca-500">
            <span class="text-sm text-gray-700">El cliente puede cancelar sus turnos</span>
        </label>

        @if ($cliente_puede_cancelar)
            <div class="sm:w-1/2">
                <x-input-label for="horas_para_cancelar" value="Hasta cuántas horas antes" />
                <select id="horas_para_cancelar" wire:model="horas_para_cancelar" class="{{ $claseSelect }}">
                    @foreach (\App\Models\Negocio::OPCIONES_HORAS_CANCELAR as $valor => $texto)
                        <option value="{{ $valor }}">{{ $texto }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('horas_para_cancelar')" class="mt-2" />
            </div>
        @else
            <p class="text-xs text-gray-500">Solo el negocio cancela. El cliente ve tu teléfono para avisar.</p>
        @endif
    </div>

    {{-- Sprint 8, HU2: lista de espera --}}
    <div class="space-y-1">
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" id="lista_de_espera" wire:model="lista_de_espera"
                   class="rounded border-gray-300 text-marca-600 shadow-sm focus:ring-marca-500">
            <span class="text-sm text-gray-700">Lista de espera para los días completos</span>
        </label>
        <p class="text-xs text-gray-500">El cliente se anota y, si alguien cancela, le llega un email para reservar. El primero que reserva se queda con el lugar.</p>
    </div>

    {{-- Opciones de texto largo: botones de radio, se leen mejor en el celular --}}
    <fieldset>
        <legend class="block font-medium text-sm text-gray-700">Elección de profesional</legend>
        <div class="mt-2 space-y-2">
            @foreach (\App\Models\Negocio::OPCIONES_ELECCION_PROFESIONAL as $valor => $texto)
                <label class="flex items-start gap-2">
                    <input type="radio" name="eleccion_profesional" value="{{ $valor }}" wire:model="eleccion_profesional"
                           class="mt-0.5 border-gray-300 text-marca-600 focus:ring-marca-500">
                    <span class="text-sm text-gray-700">{{ $texto }}</span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('eleccion_profesional')" class="mt-2" />
    </fieldset>

    <fieldset>
        <legend class="block font-medium text-sm text-gray-700">Confirmación del turno</legend>
        <div class="mt-2 space-y-2">
            @foreach (\App\Models\Negocio::OPCIONES_CONFIRMACION as $valor => $texto)
                <label class="flex items-start gap-2">
                    <input type="radio" name="confirmacion" value="{{ $valor }}" wire:model="confirmacion"
                           class="mt-0.5 border-gray-300 text-marca-600 focus:ring-marca-500">
                    <span class="text-sm text-gray-700">{{ $texto }}</span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('confirmacion')" class="mt-2" />
    </fieldset>

    {{-- Sprint 4, HU5 --}}
    <fieldset>
        <legend class="block font-medium text-sm text-gray-700">Avisos por email al negocio</legend>
        <p class="text-xs text-gray-500">A quién le llega un email cuando entra un turno, hay uno para aprobar o un cliente cancela.</p>
        <div class="mt-2 space-y-2">
            @foreach (\App\Models\Negocio::OPCIONES_AVISOS_NEGOCIO as $valor => $texto)
                <label class="flex items-start gap-2">
                    <input type="radio" name="avisos_negocio" value="{{ $valor }}" wire:model="avisos_negocio"
                           class="mt-0.5 border-gray-300 text-marca-600 focus:ring-marca-500">
                    <span class="text-sm text-gray-700">{{ $texto }}</span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('avisos_negocio')" class="mt-2" />
    </fieldset>

    <div class="flex items-center gap-4">
        <x-primary-button wire:loading.attr="disabled">Guardar reglas</x-primary-button>
        <p x-data="{ visible: false }"
           x-on:reglas-guardadas.window="visible = true; setTimeout(() => visible = false, 2000)"
           x-show="visible" x-transition style="display: none"
           class="text-sm text-gray-600">Reglas guardadas.</p>
    </div>
</form>
