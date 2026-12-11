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
                <x-input-label for="telefono" value="Teléfono" />
                <x-text-input id="telefono" type="tel" wire:model="telefono" class="mt-1 block w-full" maxlength="30" />
                <x-input-error :messages="$errors->get('telefono')" class="mt-2" />
            </div>
            {{-- WhatsApp (Sprint 7, HU3): si se carga, la vidriera muestra el botón para escribir --}}
            <div>
                <x-input-label for="whatsapp" value="WhatsApp" />
                <x-text-input id="whatsapp" type="tel" wire:model.live.debounce.500ms="whatsapp" class="mt-1 block w-full" maxlength="20"
                              placeholder="Ej: 11 2345-6789" />
                <p class="mt-1 text-xs text-gray-500">Celular con código de área, sin 0 ni 15. De otro país: empezá con + y el código.</p>
                @if ($whatsappPrueba)
                    <a href="{{ $whatsappPrueba }}" target="_blank" rel="noopener"
                       class="mt-1 inline-flex items-center gap-1 text-sm font-medium text-green-700 hover:text-green-900">
                        <x-icono nombre="chat-bubble-left-right" class="h-4 w-4" /> Probar: abrir el chat
                    </a>
                @endif
                <x-input-error :messages="$errors->get('whatsapp')" class="mt-2" />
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

    {{-- Imagen del negocio (Sprint 7, HU1): logo, color de marca y foto de portada --}}
    <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-6">
        <div class="flex items-center gap-2">
            <x-icono nombre="swatch" class="h-6 w-6 text-marca-600" />
            <h3 class="text-lg font-medium text-gray-900">Imagen del negocio</h3>
        </div>

        {{-- Logo --}}
        <div class="space-y-2">
            <h4 class="font-medium text-gray-800">Logo</h4>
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
                           class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 hover:file:bg-marca-100">
                    <p class="text-xs text-gray-500">PNG, JPG o WEBP, hasta 1 MB. Se ve mejor si es cuadrado.</p>
                    <div wire:loading wire:target="logo" class="text-xs text-marca-600">Subiendo…</div>
                    @if ($logoActual && ! $logo)
                        <button type="button" wire:click="quitarLogo" wire:confirm="¿Quitar el logo?"
                                class="text-sm text-red-600 hover:text-red-800">Quitar logo</button>
                    @endif
                </div>
            </div>
            <x-input-error :messages="$errors->get('logo')" class="mt-2" />
        </div>

        {{-- Color de marca: 8 colores probados para que todo se lea bien (decisión D1) --}}
        <fieldset class="space-y-3">
            <legend class="font-medium text-gray-800">Color</legend>
            <p class="text-sm text-gray-500">Se usa en botones, links y encabezados de todo el sitio.</p>
            <div class="grid grid-cols-4 sm:grid-cols-8 gap-3">
                @foreach ($colores as $clave => $paleta)
                    <label wire:key="color-{{ $clave }}" class="flex flex-col items-center gap-1 cursor-pointer">
                        <input type="radio" name="color" value="{{ $clave }}" wire:model.live="color" class="sr-only peer">
                        <span class="h-11 w-11 rounded-full ring-2 ring-offset-2 ring-transparent peer-checked:ring-gray-900 peer-focus-visible:ring-gray-500 flex items-center justify-center text-white"
                              style="background-color: rgb({{ $paleta['tonos'][600] }})">
                            @if ($color === $clave)
                                <x-icono nombre="check" class="h-6 w-6" />
                            @endif
                        </span>
                        <span class="text-xs text-gray-700">{{ $paleta['nombre'] }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('color')" class="mt-2" />

            {{-- Vista previa: solo este recuadro usa el color elegido hasta que se guarda --}}
            <div class="rounded-lg border border-gray-200 p-4 space-y-3" style="{{ $variablesVistaPrevia }}" aria-label="Vista previa del color">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Vista previa</p>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-2 rounded-md bg-marca-600 px-4 py-2 text-sm font-semibold text-white">
                        <x-icono nombre="calendar-days" /> Reservar turno
                    </span>
                    <span class="text-sm font-medium text-marca-600 underline">Ver mis turnos</span>
                    <span class="rounded-full bg-marca-50 px-2 py-1 text-xs font-medium text-marca-700">Hoy</span>
                </div>
            </div>
        </fieldset>

        {{-- Foto de portada: se muestra arriba de todo en la página de inicio (decisión D4) --}}
        <div class="space-y-2">
            <h4 class="font-medium text-gray-800">Foto de portada</h4>
            <div class="aspect-[3/1] w-full overflow-hidden rounded-lg border border-gray-200" style="{{ $variablesVistaPrevia }}">
                @if ($portada && method_exists($portada, 'isPreviewable') && $portada->isPreviewable() && ! $errors->has('portada'))
                    <img src="{{ $portada->temporaryUrl() }}" alt="Vista previa de la portada" class="h-full w-full object-cover">
                @elseif ($portadaActual)
                    <img src="{{ $portadaActual }}" alt="Portada actual" class="h-full w-full object-cover">
                @else
                    {{-- Sin foto: fondo degradado con el color de marca --}}
                    <div class="h-full w-full bg-gradient-to-br from-marca-500 to-marca-800 flex items-center justify-center text-white/90">
                        <span class="inline-flex items-center gap-2 text-sm"><x-icono nombre="photo" /> Sin foto: se usa este fondo</span>
                    </div>
                @endif
            </div>
            <input type="file" id="portada" wire:model="portada" accept="image/png,image/jpeg,image/webp"
                   class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-marca-50 file:px-3 file:py-2 file:text-marca-700 hover:file:bg-marca-100">
            <p class="text-xs text-gray-500">PNG, JPG o WEBP, hasta 2 MB. Se ve mejor apaisada (más ancha que alta), por ejemplo una foto del local.</p>
            <div wire:loading wire:target="portada" class="text-xs text-marca-600">Subiendo…</div>
            @if ($portadaActual && ! $portada)
                <button type="button" wire:click="quitarPortada" wire:confirm="¿Quitar la foto de portada?"
                        class="text-sm text-red-600 hover:text-red-800">Quitar portada</button>
            @endif
            <x-input-error :messages="$errors->get('portada')" class="mt-2" />
        </div>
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
