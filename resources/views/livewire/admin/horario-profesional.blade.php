{{-- Horario de un profesional: igual que el negocio, o propio (dentro del horario del negocio). --}}
<form wire:submit="guardar" class="space-y-6">

    <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-3">
        <h3 class="text-lg font-medium text-gray-900">¿Cuándo atiende?</h3>

        <label class="flex items-start gap-3 rounded-md border border-gray-200 p-3 cursor-pointer has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50">
            <input type="radio" wire:model.live="horarioPropio" value="0" name="tipo-horario" class="mt-1 text-indigo-600 focus:ring-indigo-500">
            <span>
                <span class="block font-medium text-gray-900">Igual que el negocio</span>
                <span class="block text-sm text-gray-500">Atiende en todo el horario de atención. Si cambiás el horario del negocio, se actualiza solo.</span>
            </span>
        </label>

        <label class="flex items-start gap-3 rounded-md border border-gray-200 p-3 cursor-pointer has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50">
            <input type="radio" wire:model.live="horarioPropio" value="1" name="tipo-horario" class="mt-1 text-indigo-600 focus:ring-indigo-500">
            <span>
                <span class="block font-medium text-gray-900">Horario propio</span>
                <span class="block text-sm text-gray-500">Elegís los días y las franjas, siempre dentro del horario del negocio.</span>
            </span>
        </label>
    </section>

    @if ($horarioPropio)
        <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
            <div>
                <h3 class="text-lg font-medium text-gray-900">Horario propio</h3>
                <p class="text-sm text-gray-500">Los días sin franjas no atiende.</p>
            </div>
            @include('livewire.partials.editor-franjas', ['textoCerrado' => 'No atiende'])
        </section>
    @endif

    {{-- Referencia: horario del negocio --}}
    <section class="bg-gray-50 border border-gray-200 sm:rounded-lg p-4 sm:p-6">
        <h3 class="text-sm font-medium text-gray-700">Horario del negocio</h3>
        <dl class="mt-2 grid grid-cols-[auto,1fr] gap-x-4 gap-y-1 text-sm">
            @foreach ($semanaNegocio as $dia)
                <dt class="text-gray-600">{{ $dia['dia'] }}</dt>
                <dd class="{{ $dia['abierto'] ? 'text-gray-800' : 'text-gray-400' }}">{{ $dia['texto'] }}</dd>
            @endforeach
        </dl>
    </section>

    <div class="flex items-center gap-4">
        <x-primary-button wire:loading.attr="disabled">{{ __('Save') }}</x-primary-button>
        <a href="{{ route('admin.profesionales') }}" class="text-sm text-gray-600 hover:text-gray-900">Volver a profesionales</a>
        <p x-data="{ visible: false }"
           x-on:horario-guardado.window="visible = true; setTimeout(() => visible = false, 2000)"
           x-show="visible" x-transition style="display: none"
           class="text-sm text-gray-600">{{ __('Saved.') }}</p>
    </div>
</form>
