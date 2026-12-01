{{-- Pantalla "Servicios". Mobile-first: formulario arriba y lista en tarjetas. --}}
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <p class="text-sm text-gray-600">Lo que ofrece tu negocio, con su duración y precio. Los clientes lo ven en este orden.</p>
        @unless ($mostrarFormulario)
            <x-primary-button type="button" wire:click="nuevo" class="shrink-0 self-start sm:self-auto">+ Nuevo servicio</x-primary-button>
        @endunless
    </div>

    {{-- Aviso "Guardado." que aparece 2 segundos después de guardar --}}
    <p x-data="{ visible: false }"
       x-on:servicio-guardado.window="visible = true; setTimeout(() => visible = false, 2000)"
       x-show="visible" x-transition style="display: none"
       class="text-sm text-green-700">Servicio guardado.</p>

    @if ($mostrarFormulario)
        <form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editandoId ? 'Editar servicio' : 'Nuevo servicio' }}</h3>

            <div>
                <x-input-label for="nombre" value="Nombre *" />
                <x-text-input id="nombre" wire:model="nombre" class="mt-1 block w-full" required maxlength="100"
                              placeholder="Ej: Corte de pelo" />
                <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="descripcion" value="Descripción" />
                <x-text-input id="descripcion" wire:model="descripcion" class="mt-1 block w-full" maxlength="255"
                              placeholder="Ej: Incluye lavado y peinado" />
                <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="duracion" value="Duración en minutos *" />
                    <x-text-input id="duracion" type="number" inputmode="numeric" min="5" max="480" step="5"
                                  wire:model="duracion" class="mt-1 block w-full" required />
                    <p class="mt-1 text-xs text-gray-500">De 5 en 5, hasta 480 (8 horas).</p>
                    <x-input-error :messages="$errors->get('duracion')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="precio" value="Precio en pesos" />
                    <x-text-input id="precio" type="text" inputmode="decimal" wire:model="precio" class="mt-1 block w-full"
                                  placeholder="Ej: 8000" />
                    <p class="mt-1 text-xs text-gray-500">Opcional. Solo se muestra, no se cobra online.</p>
                    <x-input-error :messages="$errors->get('precio')" class="mt-2" />
                </div>
            </div>

            <div class="flex items-center gap-4">
                <x-primary-button wire:loading.attr="disabled">{{ __('Save') }}</x-primary-button>
                <x-secondary-button type="button" wire:click="cancelar">Cancelar</x-secondary-button>
            </div>
        </form>
    @endif

    {{-- Lista de servicios --}}
    @if ($servicios->isEmpty())
        <div class="bg-white shadow sm:rounded-lg p-6 text-center text-gray-500">
            Todavía no cargaste servicios.
        </div>
    @else
        <ul class="bg-white shadow sm:rounded-lg divide-y divide-gray-100">
            @foreach ($servicios as $servicio)
                <li wire:key="servicio-{{ $servicio->id }}" class="p-4 flex items-start gap-3 {{ $servicio->activo ? '' : 'bg-gray-50' }}">
                    {{-- Subir / bajar --}}
                    <div class="flex flex-col">
                        <button type="button" wire:click="subir({{ $servicio->id }})" @disabled($loop->first)
                                class="p-1 text-gray-400 hover:text-indigo-600 disabled:opacity-30" title="Subir" aria-label="Subir {{ $servicio->nombre }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 5a1 1 0 01.7.3l5 5a1 1 0 01-1.4 1.4L10 7.4l-4.3 4.3a1 1 0 01-1.4-1.4l5-5A1 1 0 0110 5z" clip-rule="evenodd"/></svg>
                        </button>
                        <button type="button" wire:click="bajar({{ $servicio->id }})" @disabled($loop->last)
                                class="p-1 text-gray-400 hover:text-indigo-600 disabled:opacity-30" title="Bajar" aria-label="Bajar {{ $servicio->nombre }}">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 15a1 1 0 01-.7-.3l-5-5a1 1 0 011.4-1.4l4.3 4.3 4.3-4.3a1 1 0 011.4 1.4l-5 5a1 1 0 01-.7.3z" clip-rule="evenodd"/></svg>
                        </button>
                    </div>

                    <div class="flex-1 min-w-0">
                        <p class="font-medium {{ $servicio->activo ? 'text-gray-900' : 'text-gray-400' }}">
                            {{ $servicio->nombre }}
                            @unless ($servicio->activo)
                                <span class="ms-1 rounded bg-gray-200 px-1.5 py-0.5 text-xs font-normal text-gray-600">Inactivo</span>
                            @endunless
                        </p>
                        <p class="text-sm {{ $servicio->activo ? 'text-gray-600' : 'text-gray-400' }}">
                            {{ $servicio->duracionTexto() }}@if ($servicio->precioTexto()) · {{ $servicio->precioTexto() }}@endif
                        </p>
                        @if ($servicio->descripcion)
                            <p class="text-sm text-gray-500 truncate">{{ $servicio->descripcion }}</p>
                        @endif
                        @if ($servicio->activo)
                            @if ($servicio->profesionales_activos_count === 0)
                                <p class="mt-1 text-sm text-amber-700">Nadie lo hace todavía: no aparece en el inicio ni se va a poder reservar.</p>
                            @else
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $servicio->profesionales_activos_count === 1 ? 'Lo hace 1 profesional' : 'Lo hacen '.$servicio->profesionales_activos_count.' profesionales' }}
                                </p>
                            @endif
                        @endif
                    </div>

                    <div class="flex flex-col sm:flex-row items-end sm:items-center gap-2 text-sm">
                        <button type="button" wire:click="editar({{ $servicio->id }})"
                                class="font-medium text-indigo-600 hover:text-indigo-800">Editar</button>
                        <button type="button" wire:click="alternarActivo({{ $servicio->id }})"
                                class="font-medium {{ $servicio->activo ? 'text-gray-500 hover:text-red-600' : 'text-green-700 hover:text-green-900' }}">
                            {{ $servicio->activo ? 'Desactivar' : 'Activar' }}
                        </button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
