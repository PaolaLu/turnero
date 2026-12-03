{{-- Pantalla "Feriados y cierres" (Sprint 5, HU1). Mobile-first: formulario arriba y lista en tarjetas. --}}
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <p class="text-sm text-gray-600">Los días u horas en que el negocio no atiende. En esos horarios no se ofrecen turnos y el inicio avisa que está cerrado.</p>
        @unless ($mostrarFormulario)
            <x-primary-button type="button" wire:click="nuevo" class="shrink-0 self-start sm:self-auto">+ Nuevo cierre</x-primary-button>
        @endunless
    </div>

    {{-- Aviso "Guardado." que aparece 2 segundos después de guardar --}}
    <p x-data="{ visible: false }"
       x-on:cierre-guardado.window="visible = true; setTimeout(() => visible = false, 2000)"
       x-show="visible" x-transition style="display: none"
       class="text-sm text-green-700">Cierre guardado.</p>

    @if ($mostrarFormulario)
        <form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editandoId ? 'Editar cierre' : 'Nuevo cierre' }}</h3>

            <fieldset>
                <legend class="block font-medium text-sm text-gray-700">¿Qué cerrás? *</legend>
                <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @foreach (\App\Livewire\Admin\FeriadosYCierres::TIPOS as $valor => $texto)
                        <label class="flex items-center gap-2 rounded-md border px-3 py-2 text-sm cursor-pointer {{ $tipo === $valor ? 'border-indigo-500 bg-indigo-50' : 'border-gray-300' }}">
                            <input type="radio" wire:model.live="tipo" value="{{ $valor }}" class="text-indigo-600 focus:ring-indigo-500">
                            {{ $texto }}
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('tipo')" class="mt-2" />
            </fieldset>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="fechaDesde" :value="$tipo === 'dias' ? 'Desde *' : 'Fecha *'" />
                    <x-text-input id="fechaDesde" type="date" wire:model="fechaDesde" class="mt-1 block w-full" required
                                  :min="$editandoId ? null : $hoy" />
                    <x-input-error :messages="$errors->get('fechaDesde')" class="mt-2" />
                </div>
                @if ($tipo === 'dias')
                    <div>
                        <x-input-label for="fechaHasta" value="Hasta (inclusive) *" />
                        <x-text-input id="fechaHasta" type="date" wire:model="fechaHasta" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('fechaHasta')" class="mt-2" />
                    </div>
                @endif
            </div>

            @if ($tipo === 'horas')
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="horaDesde" value="Desde las *" />
                        <x-text-input id="horaDesde" type="time" wire:model="horaDesde" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('horaDesde')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="horaHasta" value="Hasta las *" />
                        <x-text-input id="horaHasta" type="time" wire:model="horaHasta" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('horaHasta')" class="mt-2" />
                    </div>
                </div>
            @endif

            <div>
                <x-input-label for="motivo" value="Motivo" />
                <x-text-input id="motivo" wire:model="motivo" class="mt-1 block w-full" maxlength="100"
                              placeholder="Ej: Navidad, Vacaciones, Inventario" />
                <p class="mt-1 text-xs text-gray-500">Opcional. Lo ven los clientes en el inicio.</p>
                <x-input-error :messages="$errors->get('motivo')" class="mt-2" />
            </div>

            <div class="flex items-center gap-4">
                <x-primary-button wire:loading.attr="disabled">{{ __('Save') }}</x-primary-button>
                <x-secondary-button type="button" wire:click="cancelar">Cancelar</x-secondary-button>
            </div>
        </form>
    @endif

    {{-- Lista de cierres que todavía no terminaron --}}
    @if ($cierres->isEmpty())
        <div class="bg-white shadow sm:rounded-lg p-6 text-center text-gray-500">
            No tenés feriados ni cierres cargados.
        </div>
    @else
        <ul class="bg-white shadow sm:rounded-lg divide-y divide-gray-100">
            @foreach ($cierres as $cierre)
                <li wire:key="cierre-{{ $cierre->id }}" class="p-4 flex items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-gray-900">{{ $cierre->cuandoTexto() }}</p>
                        <p class="text-sm text-gray-600">{{ $cierre->motivo ?: 'Sin motivo' }}</p>
                    </div>
                    <div class="flex flex-col sm:flex-row items-end sm:items-center gap-2 text-sm">
                        <button type="button" wire:click="editar({{ $cierre->id }})"
                                class="font-medium text-indigo-600 hover:text-indigo-800">Editar</button>
                        <button type="button" wire:click="eliminar({{ $cierre->id }})"
                                wire:confirm="¿Eliminar el cierre del {{ $cierre->cuandoTexto() }}? Ese horario se vuelve a poder reservar."
                                class="font-medium text-gray-500 hover:text-red-600">Eliminar</button>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="text-xs text-gray-500">Los cierres que ya pasaron no se muestran.</p>
    @endif
</div>
