{{-- Pantalla "Ausencias" (Sprint 5, HU2). Mobile-first: formulario arriba y lista en tarjetas. --}}
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <p class="text-sm text-gray-600">
            @if ($esAdmin)
                Vacaciones, días libres o unas horas en que un profesional no atiende. Solo se bloquea su agenda: los demás siguen recibiendo turnos.
            @else
                Tus vacaciones, días libres o unas horas en que no atendés. En esos horarios no te van a reservar turnos.
            @endif
        </p>
        @if ($puedeCargar && ! $mostrarFormulario)
            <x-primary-button type="button" wire:click="nuevo" class="shrink-0 self-start sm:self-auto">+ Nueva ausencia</x-primary-button>
        @endif
    </div>

    <p x-data="{ visible: false }"
       x-on:bloqueo-guardado.window="visible = true; setTimeout(() => visible = false, 2000)"
       x-show="visible" x-transition style="display: none"
       class="text-sm text-green-700">Ausencia guardada.</p>

    @if ($aviso)
        <p class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900" role="status">{{ $aviso }}</p>
    @endif

    @if ($mostrarFormulario)
        <form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editandoId ? 'Editar ausencia' : 'Nueva ausencia' }}</h3>

            @if ($esAdmin)
                <div>
                    <x-input-label for="profesionalId" value="Profesional *" />
                    <select id="profesionalId" wire:model="profesionalId" required
                            class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">Elegí quién no atiende</option>
                        @foreach ($profesionales as $p)
                            <option value="{{ $p->id }}">{{ $p->nombre() }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('profesionalId')" class="mt-2" />
                </div>
            @endif

            @include('livewire.partials.campos-bloqueo', [
                'pregunta' => $esAdmin ? '¿Cuándo no atiende? *' : '¿Cuándo no atendés? *',
                'ejemploMotivo' => 'Ej: Vacaciones, Turno médico, Capacitación',
                'ayudaMotivo' => 'Opcional. Solo lo ve el negocio, los clientes no.',
            ])

            <div class="flex items-center gap-4">
                <x-primary-button wire:loading.attr="disabled">{{ __('Save') }}</x-primary-button>
                <x-secondary-button type="button" wire:click="cancelar">Cancelar</x-secondary-button>
            </div>
        </form>
    @endif

    @if ($ausencias->isEmpty())
        <div class="bg-white shadow sm:rounded-lg p-6 text-center text-gray-500">
            No hay ausencias cargadas.
        </div>
    @else
        <ul class="bg-white shadow sm:rounded-lg divide-y divide-gray-100">
            @foreach ($ausencias as $ausencia)
                <li wire:key="ausencia-{{ $ausencia->id }}" class="p-4 flex items-start gap-3">
                    <div class="flex-1 min-w-0">
                        @if ($esAdmin)
                            <p class="text-sm font-semibold text-indigo-700">{{ $ausencia->profesional->nombre() }}</p>
                        @endif
                        <p class="font-medium text-gray-900">{{ $ausencia->cuandoTexto() }}</p>
                        <p class="text-sm text-gray-600">{{ $ausencia->motivo ?: 'Sin motivo' }}</p>
                        @include('livewire.partials.turnos-afectados', ['bloqueo' => $ausencia, 'afectados' => $ausencia->turnosAfectados()])
                    </div>
                    <div class="flex flex-col sm:flex-row items-end sm:items-center gap-2 text-sm">
                        <button type="button" wire:click="editar({{ $ausencia->id }})"
                                class="font-medium text-indigo-600 hover:text-indigo-800">Editar</button>
                        <button type="button" wire:click="eliminar({{ $ausencia->id }})"
                                wire:confirm="¿Eliminar la ausencia del {{ $ausencia->cuandoTexto() }}? Ese horario se vuelve a poder reservar."
                                class="font-medium text-gray-500 hover:text-red-600">Eliminar</button>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="text-xs text-gray-500">Las ausencias que ya pasaron no se muestran.</p>
    @endif
</div>
