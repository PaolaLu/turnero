{{-- Editor de franjas por día. Usa $dias y la propiedad Livewire $horarios. Un día sin franjas muestra $textoCerrado. --}}
<div class="divide-y divide-gray-100">
    @foreach ($dias as $dia => $nombreDia)
        <div wire:key="dia-{{ $dia }}" class="py-3 flex flex-col sm:flex-row sm:items-start gap-2 sm:gap-4">
            <div class="sm:w-32 sm:pt-2 font-medium text-gray-800">{{ $nombreDia }}</div>

            <div class="flex-1 space-y-2">
                @forelse ($horarios[$dia] ?? [] as $i => $franja)
                    <div wire:key="franja-{{ $dia }}-{{ $i }}">
                        <div class="flex items-center gap-2">
                            <input type="time" wire:model="horarios.{{ $dia }}.{{ $i }}.apertura" aria-label="Apertura {{ $nombreDia }} {{ $i + 1 }}"
                                   class="min-w-0 flex-1 sm:flex-none rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <span class="text-gray-500">a</span>
                            <input type="time" wire:model="horarios.{{ $dia }}.{{ $i }}.cierre" aria-label="Cierre {{ $nombreDia }} {{ $i + 1 }}"
                                   class="min-w-0 flex-1 sm:flex-none rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <button type="button" wire:click="quitarFranja({{ $dia }}, {{ $i }})"
                                    class="shrink-0 p-2 text-gray-400 hover:text-red-600" title="Quitar franja" aria-label="Quitar franja">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.3 4.3a1 1 0 011.4 0L10 8.6l4.3-4.3a1 1 0 111.4 1.4L11.4 10l4.3 4.3a1 1 0 01-1.4 1.4L10 11.4l-4.3 4.3a1 1 0 01-1.4-1.4L8.6 10 4.3 5.7a1 1 0 010-1.4z" clip-rule="evenodd"/></svg>
                            </button>
                        </div>
                        <x-input-error :messages="array_merge($errors->get('horarios.'.$dia.'.'.$i.'.apertura'), $errors->get('horarios.'.$dia.'.'.$i.'.cierre'))" class="mt-1" />
                    </div>
                @empty
                    <p class="text-sm text-gray-500 sm:pt-2">{{ $textoCerrado }}</p>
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
