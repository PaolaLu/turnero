{{--
    Campos compartidos para cargar un bloqueo de agenda (Sprint 5): "Feriados y cierres" y "Ausencias".
    Recibe: $pregunta, $ejemploMotivo, $ayudaMotivo, y usa $tipo, $editandoId y $hoy del componente.
--}}
<fieldset>
    <legend class="block font-medium text-sm text-gray-700">{{ $pregunta }}</legend>
    <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2">
        @foreach (\App\Models\Bloqueo::TIPOS as $valor => $texto)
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
                  placeholder="{{ $ejemploMotivo }}" />
    <p class="mt-1 text-xs text-gray-500">{{ $ayudaMotivo }}</p>
    <x-input-error :messages="$errors->get('motivo')" class="mt-2" />
</div>
