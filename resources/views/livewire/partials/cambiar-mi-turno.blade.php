{{--
    Panel "Cambiar día u hora" de Mis turnos (Sprint 5, HU5). Mismo profesional y servicio.
    Recibe: $turno, $horas ("H:i" libres), $primerDia y $ultimoDia; usa $negocio de la vista.
--}}
@php $quedan = $turno->cambiosQueLeQuedan($negocio); @endphp
<div class="rounded-md border border-indigo-200 bg-indigo-50 p-3 space-y-3">
    <p class="text-sm font-semibold text-indigo-900">Elegí el nuevo día y hora con {{ $turno->profesional->nombre() }}</p>

    <div>
        <x-input-label for="nuevaFecha" value="Día" />
        <input type="date" id="nuevaFecha" wire:model.live="nuevaFecha" min="{{ $primerDia }}" max="{{ $ultimoDia }}"
               class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
    </div>

    <div>
        <p class="block font-medium text-sm text-gray-700">Hora</p>
        @if ($horas->isEmpty())
            <p class="mt-1 text-sm text-gray-600">No hay horarios libres ese día. Probá otro día.</p>
        @else
            <div class="mt-1 grid grid-cols-4 gap-2">
                @foreach ($horas as $hora)
                    <button type="button" wire:key="mi-hora-{{ $hora }}" wire:click="elegirHora('{{ $hora }}')"
                            @class([
                                'rounded-md border px-2 py-2 text-sm font-medium',
                                'border-indigo-600 bg-indigo-600 text-white' => $nuevaHora === $hora,
                                'border-gray-300 bg-white text-gray-800 hover:border-indigo-400' => $nuevaHora !== $hora,
                            ])>{{ $hora }}</button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($errorCambio)
        <p class="text-sm text-red-700" role="alert">{{ $errorCambio }}</p>
    @endif

    <div class="flex items-center gap-4">
        <x-primary-button type="button" wire:click="confirmarCambio" :disabled="$nuevaHora === ''">Confirmar cambio</x-primary-button>
        <button type="button" wire:click="cerrarCambio" class="text-sm font-medium text-gray-600 hover:text-gray-800">Volver</button>
    </div>
    <p class="text-xs text-gray-600">
        @if ($quedan === null)
            Podés cambiar este turno las veces que quieras.
        @elseif ($quedan === 1)
            Es el último cambio que podés hacer en este turno.
        @else
            Podés cambiar este turno {{ $quedan }} veces más.
        @endif
        @if ($negocio->confirmacionManual())
            El negocio tiene que confirmar el horario nuevo.
        @endif
    </p>
</div>
