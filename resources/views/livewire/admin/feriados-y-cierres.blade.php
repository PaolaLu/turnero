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
       x-on:bloqueo-guardado.window="visible = true; setTimeout(() => visible = false, 2000)"
       x-show="visible" x-transition style="display: none"
       class="text-sm text-green-700">Cierre guardado.</p>

    @if ($aviso)
        <p class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900" role="status">{{ $aviso }}</p>
    @endif

    @if ($mostrarFormulario)
        <form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editandoId ? 'Editar cierre' : 'Nuevo cierre' }}</h3>

            @include('livewire.partials.campos-bloqueo', [
                'pregunta' => '¿Qué cerrás? *',
                'ejemploMotivo' => 'Ej: Navidad, Vacaciones, Inventario',
                'ayudaMotivo' => 'Opcional. Lo ven los clientes en el inicio.',
            ])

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
                        @include('livewire.partials.turnos-afectados', ['bloqueo' => $cierre, 'afectados' => $cierre->turnosAfectados()])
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
