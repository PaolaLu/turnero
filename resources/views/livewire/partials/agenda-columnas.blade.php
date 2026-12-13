{{--
    Vista "Columnas" de la Agenda (Sprint 7, HU5): una columna por profesional y una fila por horario.
    Las posiciones (top y alto en %) las calcula App\Services\GrillaDeAgenda.
    En pantallas angostas se desplaza de costado; cada columna mide al menos 10rem.
--}}
@php
    // Alto de cada fila: 2.75rem. Con 15 minutos por fila, una hora mide 11rem.
    $altoTotal = count($grilla['filas']) * 2.75;
    $estiloTurno = [
        \App\Models\Turno::CONFIRMADO => 'bg-green-50 border-green-600 text-green-950 hover:bg-green-100',
        \App\Models\Turno::PENDIENTE => 'bg-amber-50 border-amber-500 text-amber-950 hover:bg-amber-100',
        \App\Models\Turno::ESPERANDO_PAGO => 'bg-amber-50 border-amber-500 text-amber-950 hover:bg-amber-100 border-dashed',
        // Sprint 8, HU1
        \App\Models\Turno::COMPLETADO => 'bg-marca-50 border-marca-600 text-marca-950 hover:bg-marca-100',
        \App\Models\Turno::AUSENTE => 'bg-red-50 border-red-500 text-red-950 hover:bg-red-100',
    ];
    $estiloGris = [
        'fuera' => 'bg-gray-100',
        'cierre' => 'bg-gray-200 bg-[repeating-linear-gradient(45deg,transparent,transparent_6px,rgba(0,0,0,0.05)_6px,rgba(0,0,0,0.05)_12px)]',
        'ausencia' => 'bg-gray-200 bg-[repeating-linear-gradient(45deg,transparent,transparent_6px,rgba(0,0,0,0.05)_6px,rgba(0,0,0,0.05)_12px)]',
    ];
@endphp

@if ($grilla['vacia'])
    <div class="bg-white shadow sm:rounded-lg p-4">
        <p class="text-gray-600">No hay horarios de atención ni turnos este día.</p>
    </div>
@else
    <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
        <div class="min-w-max">
            {{-- Encabezado: nombre de cada profesional --}}
            <div class="flex border-b border-gray-200 sticky top-0 bg-white z-10">
                <div class="w-14 shrink-0"></div>
                @foreach ($grilla['columnas'] as $columna)
                    <div wire:key="cabecera-{{ $columna['profesional']->id }}" class="w-40 lg:w-auto lg:min-w-[10rem] lg:flex-1 shrink-0 border-l border-gray-100 px-2 py-2 text-center">
                        <p class="truncate text-sm font-semibold text-gray-900">{{ $columna['profesional']->nombre() }}</p>
                        <p class="text-xs text-gray-500">{{ count($columna['turnos']) }} {{ count($columna['turnos']) === 1 ? 'turno' : 'turnos' }}</p>
                    </div>
                @endforeach
            </div>

            <div class="flex">
                {{-- Horas a la izquierda --}}
                <div class="relative w-14 shrink-0" style="height: {{ $altoTotal }}rem">
                    @foreach ($grilla['horas'] as $hora)
                        <span class="absolute right-2 -translate-y-1/2 text-xs text-gray-500 first:translate-y-0" style="top: {{ $hora['top'] }}%">{{ $hora['texto'] }}</span>
                    @endforeach
                </div>

                @foreach ($grilla['columnas'] as $columna)
                    <div wire:key="columna-{{ $columna['profesional']->id }}"
                         class="relative w-40 lg:w-auto lg:min-w-[10rem] lg:flex-1 shrink-0 border-l border-gray-100"
                         style="height: {{ $altoTotal }}rem; background-image: repeating-linear-gradient(to bottom, transparent 0, transparent calc(2.75rem - 1px), rgb(243 244 246) calc(2.75rem - 1px), rgb(243 244 246) 2.75rem)">
                        {{-- Fuera de horario, cierres y ausencias --}}
                        @foreach ($columna['grises'] as $gris)
                            <div class="absolute inset-x-0 {{ $estiloGris[$gris['tipo']] }}" style="top: {{ $gris['top'] }}%; height: {{ $gris['alto'] }}%">
                                @if ($gris['tipo'] !== 'fuera' || $gris['alto'] > 8)
                                    <p class="px-2 pt-1 text-xs text-gray-500 truncate">{{ $gris['texto'] }}</p>
                                @endif
                            </div>
                        @endforeach

                        {{-- Turnos: tocar uno muestra sus datos y acciones debajo --}}
                        @foreach ($columna['turnos'] as $bloque)
                            @php $t = $bloque['turno']; @endphp
                            <button type="button" wire:key="bloque-{{ $t->id }}" wire:click="seleccionar({{ $t->id }})"
                                    aria-pressed="{{ $seleccionado?->id === $t->id ? 'true' : 'false' }}"
                                    @class([
                                        'absolute inset-x-1 flex flex-col justify-start overflow-hidden rounded-md border-l-4 px-2 py-1 text-left text-xs shadow-sm focus:outline-none focus:ring-2 focus:ring-marca-500',
                                        $estiloTurno[$t->estado] ?? 'bg-gray-50 border-gray-400',
                                        'ring-2 ring-marca-600' => $seleccionado?->id === $t->id,
                                    ])
                                    style="top: calc({{ $bloque['top'] }}% + 1px); height: calc({{ $bloque['alto'] }}% - 2px)">
                                <span class="block font-semibold">{{ $t->inicio->format('H:i') }} {{ $t->cliente->name }}</span>
                                <span class="block truncate">{{ $t->servicio->nombre }}@if ($t->estaPendiente()) · Falta aprobar @elseif ($t->estaAusente()) · No vino @elseif ($t->esperandoPago()) · Esperando pago @endif</span>
                            </button>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if ($cancelados > 0)
        <p class="text-xs text-gray-500">Los turnos cancelados ({{ $cancelados }}) no se muestran en las columnas. Están en la vista Lista.</p>
    @endif
@endif

{{-- Tarjeta del turno tocado, con las mismas acciones que en la Lista --}}
@if ($seleccionado)
    @php $turno = $seleccionado; @endphp
    <div class="space-y-2">
        <div class="flex items-center justify-between">
            <h3 class="font-semibold text-gray-900">Turno elegido</h3>
            <button type="button" wire:click="seleccionar({{ $turno->id }})" class="text-sm text-gray-600 hover:text-gray-900">Cerrar</button>
        </div>
        @include('livewire.partials.turno-agenda')
    </div>
@elseif (! $grilla['vacia'])
    <p class="text-sm text-gray-500">Tocá un turno para ver sus datos, escribirle al cliente o cambiarlo.</p>
@endif
