{{--
    Panel "Reprogramar" de la Agenda (Sprint 5, HU4, solo admin).
    Recibe: $turno, $profesionales (los que hacen el servicio), $horas ("H:i" libres), $primerDia y $ultimoDia.
--}}
<div class="mt-3 rounded-md border border-indigo-200 bg-indigo-50 p-3 space-y-3">
    <p class="text-sm font-semibold text-indigo-900">Reprogramar el turno de {{ $turno->cliente->name }}</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <x-input-label for="nuevoProfesionalId" value="Profesional" />
            <select id="nuevoProfesionalId" wire:model.live="nuevoProfesionalId"
                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @foreach ($profesionales as $p)
                    <option value="{{ $p->id }}">{{ $p->nombre() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-input-label for="nuevaFecha" value="Día" />
            <input type="date" id="nuevaFecha" wire:model.live="nuevaFecha" min="{{ $primerDia }}" max="{{ $ultimoDia }}"
                   class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
        </div>
    </div>

    <div>
        <p class="block font-medium text-sm text-gray-700">Hora</p>
        @if ($horas->isEmpty())
            <p class="mt-1 text-sm text-gray-600">No hay horarios libres ese día con ese profesional. Probá otro día.</p>
        @else
            <div class="mt-1 grid grid-cols-4 sm:grid-cols-6 gap-2">
                @foreach ($horas as $hora)
                    <button type="button" wire:key="hora-{{ $hora }}" wire:click="elegirHora('{{ $hora }}')"
                            @class([
                                'rounded-md border px-2 py-2 text-sm font-medium',
                                'border-indigo-600 bg-indigo-600 text-white' => $nuevaHora === $hora,
                                'border-gray-300 bg-white text-gray-800 hover:border-indigo-400' => $nuevaHora !== $hora,
                            ])>{{ $hora }}</button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($errorReprogramar)
        <p class="text-sm text-red-700" role="alert">{{ $errorReprogramar }}</p>
    @endif

    <div class="flex items-center gap-4">
        <x-primary-button type="button" wire:click="confirmarReprogramar" :disabled="$nuevaHora === ''">Confirmar cambio</x-primary-button>
        <button type="button" wire:click="cerrarReprogramar" class="text-sm font-medium text-gray-600 hover:text-gray-800">Cancelar</button>
    </div>
    <p class="text-xs text-gray-600">Al confirmar, al cliente le llega un email con el horario nuevo y el anterior.</p>
</div>
