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

        @include('livewire.partials.editor-franjas', ['textoCerrado' => 'Cerrado'])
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
