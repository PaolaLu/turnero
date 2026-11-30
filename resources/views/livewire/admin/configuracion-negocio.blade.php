{{-- Formulario "Mi negocio". Mobile-first: en el celular todo va en una columna. --}}
<form wire:submit="guardar" class="space-y-6">

    {{-- Datos del negocio --}}
    <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
        <h3 class="text-lg font-medium text-gray-900">Datos del negocio</h3>

        <div>
            <x-input-label for="nombre" value="Nombre del negocio *" />
            <x-text-input id="nombre" wire:model="nombre" class="mt-1 block w-full" required maxlength="100" />
            <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="descripcion" value="Descripción corta" />
            <x-text-input id="descripcion" wire:model="descripcion" class="mt-1 block w-full" maxlength="255"
                          placeholder="Ej: Peluquería unisex en el centro" />
            <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="telefono" value="Teléfono / WhatsApp" />
                <x-text-input id="telefono" type="tel" wire:model="telefono" class="mt-1 block w-full" maxlength="30" />
                <x-input-error :messages="$errors->get('telefono')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="email" value="Email de contacto" />
                <x-text-input id="email" type="email" wire:model="email" class="mt-1 block w-full" maxlength="150" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="direccion" value="Dirección" />
            <x-text-input id="direccion" wire:model="direccion" class="mt-1 block w-full" maxlength="200" />
            <x-input-error :messages="$errors->get('direccion')" class="mt-2" />
        </div>
    </section>

    {{-- Logo --}}
    <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
        <h3 class="text-lg font-medium text-gray-900">Logo</h3>

        <div class="flex items-center gap-4">
            <div class="h-20 w-20 shrink-0 rounded-lg border border-gray-200 bg-gray-50 flex items-center justify-center overflow-hidden">
                {{-- Vista previa solo si es una imagen válida (un PDF, por ejemplo, no se puede previsualizar) --}}
                @if ($logo && method_exists($logo, 'isPreviewable') && $logo->isPreviewable() && ! $errors->has('logo'))
                    <img src="{{ $logo->temporaryUrl() }}" alt="Vista previa del logo" class="h-full w-full object-contain">
                @elseif ($logoActual)
                    <img src="{{ $logoActual }}" alt="Logo actual" class="h-full w-full object-contain">
                @else
                    <x-application-logo class="h-10 w-10 text-gray-400" :generico="true" />
                @endif
            </div>

            <div class="space-y-2 min-w-0">
                <input type="file" id="logo" wire:model="logo" accept="image/png,image/jpeg,image/webp"
                       class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-700 hover:file:bg-indigo-100">
                <p class="text-xs text-gray-500">PNG, JPG o WEBP, hasta 1 MB. Se ve mejor si es cuadrado.</p>
                <div wire:loading wire:target="logo" class="text-xs text-indigo-600">Subiendo…</div>
                @if ($logoActual && ! $logo)
                    <button type="button" wire:click="quitarLogo" wire:confirm="¿Quitar el logo?"
                            class="text-sm text-red-600 hover:text-red-800">Quitar logo</button>
                @endif
            </div>
        </div>
        <x-input-error :messages="$errors->get('logo')" class="mt-2" />
    </section>

    {{-- Horarios de atención: cada día puede tener varias franjas; sin franjas = cerrado --}}
    <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
        <div>
            <h3 class="text-lg font-medium text-gray-900">Horarios de atención</h3>
            <p class="text-sm text-gray-500">Agregá una o más franjas por día (por ejemplo 9 a 13 y 16 a 20). Los días sin franjas figuran como cerrados.</p>
        </div>

        <div class="divide-y divide-gray-100">
            @foreach ($dias as $dia => $nombreDia)
                <div wire:key="dia-{{ $dia }}" class="py-3 flex flex-col sm:flex-row sm:items-start gap-2 sm:gap-4">
                    <div class="sm:w-32 sm:pt-2 font-medium text-gray-800">{{ $nombreDia }}</div>

                    <div class="flex-1 space-y-2">
                        @forelse ($horarios[$dia] ?? [] as $i => $franja)
                            <div wire:key="franja-{{ $dia }}-{{ $i }}">
                                <div class="flex items-center gap-2">
                                    <input type="time" wire:model="horarios.{{ $dia }}.{{ $i }}.apertura" aria-label="Apertura {{ $nombreDia }} {{ $i + 1 }}"
                                           class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <span class="text-gray-500">a</span>
                                    <input type="time" wire:model="horarios.{{ $dia }}.{{ $i }}.cierre" aria-label="Cierre {{ $nombreDia }} {{ $i + 1 }}"
                                           class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <button type="button" wire:click="quitarFranja({{ $dia }}, {{ $i }})"
                                            class="p-2 text-gray-400 hover:text-red-600" title="Quitar franja" aria-label="Quitar franja">
                                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.3 4.3a1 1 0 011.4 0L10 8.6l4.3-4.3a1 1 0 111.4 1.4L11.4 10l4.3 4.3a1 1 0 01-1.4 1.4L10 11.4l-4.3 4.3a1 1 0 01-1.4-1.4L8.6 10 4.3 5.7a1 1 0 010-1.4z" clip-rule="evenodd"/></svg>
                                    </button>
                                </div>
                                <x-input-error :messages="array_merge($errors->get('horarios.'.$dia.'.'.$i.'.apertura'), $errors->get('horarios.'.$dia.'.'.$i.'.cierre'))" class="mt-1" />
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 sm:pt-2">Cerrado</p>
                        @endforelse

                        <x-input-error :messages="$errors->get('horarios.'.$dia)" />

                        <button type="button" wire:click="agregarFranja({{ $dia }})"
                                class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            + Agregar franja
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="flex items-center gap-4">
        <x-primary-button wire:loading.attr="disabled">{{ __('Save') }}</x-primary-button>
        {{-- Aviso "Guardado." que aparece 2 segundos después de guardar --}}
        <p x-data="{ visible: false }"
           x-on:negocio-guardado.window="visible = true; setTimeout(() => visible = false, 2000)"
           x-show="visible" x-transition style="display: none"
           class="text-sm text-gray-600">{{ __('Saved.') }}</p>
    </div>
</form>
