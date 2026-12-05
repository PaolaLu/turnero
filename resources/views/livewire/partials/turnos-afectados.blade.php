{{--
    Turnos ya reservados que caen en un cierre o ausencia (Sprint 5, HU3).
    Recibe: $bloqueo, $afectados (sus turnos afectados) y $puedeCancelar (solo el admin).
--}}
@if ($afectados->isNotEmpty())
    <div class="mt-3 rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 space-y-2">
        <p class="font-semibold">
            {{ $afectados->count() === 1 ? 'Hay 1 turno reservado en este horario' : 'Hay '.$afectados->count().' turnos reservados en este horario' }}
        </p>
        <ul class="space-y-2">
            @foreach ($afectados as $turno)
                <li wire:key="afectado-{{ $bloqueo->id }}-{{ $turno->id }}" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                    <span>
                        {{ $turno->cuandoTexto() }} · {{ $turno->servicio->nombre }} · {{ $turno->cliente->name }}
                        @if ($puedeCancelar) (con {{ $turno->profesional->nombre() }})@endif
                    </span>
                    @if ($puedeCancelar)
                        <button type="button" wire:click="cancelarTurnoAfectado({{ $bloqueo->id }}, {{ $turno->id }})"
                                wire:confirm="¿Cancelar el turno de {{ $turno->cliente->name }} ({{ $turno->cuandoTexto() }})? Le mandamos un email avisándole."
                                class="self-start sm:self-auto shrink-0 font-semibold text-red-700 hover:text-red-900">Cancelar y avisar</button>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($puedeCancelar && $afectados->count() > 1)
            <button type="button" wire:click="cancelarTodosLosAfectados({{ $bloqueo->id }})"
                    wire:confirm="¿Cancelar los {{ $afectados->count() }} turnos? A cada cliente le mandamos un email."
                    class="font-semibold text-red-700 hover:text-red-900">Cancelar todos y avisar</button>
        @endif
        @unless ($puedeCancelar)
            <p class="text-xs">{{ $afectados->count() === 1 ? 'Avisale al negocio para que lo cancele o lo reprograme.' : 'Avisale al negocio para que los cancele o los reprograme.' }}</p>
        @endunless
    </div>
@endif
