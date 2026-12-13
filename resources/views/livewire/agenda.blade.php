{{-- Agenda por día (Sprint 3, HU5). Mobile-first: una tarjeta por turno. --}}
@php
    $diaTexto = fn ($d) => \App\Models\HorarioAtencion::DIAS[$d->dayOfWeekIso].' '.$d->format('j/n');
@endphp

{{-- En la compu (pantalla ancha) arranca en Columnas, salvo que la URL ya diga qué vista mostrar (Sprint 7, HU5) --}}
<div @class(['space-y-6 mx-auto', 'max-w-2xl' => $vista !== \App\Livewire\Agenda::COLUMNAS, 'max-w-6xl' => $vista === \App\Livewire\Agenda::COLUMNAS])
     x-data
     x-init="if (! new URLSearchParams(location.search).has('vista') && window.matchMedia('(min-width: 1024px)').matches) { $wire.cambiarVista('{{ \App\Livewire\Agenda::COLUMNAS }}') }">
    @if ($aviso)
        <p class="rounded-lg bg-marca-50 border border-marca-200 p-3 text-sm text-marca-800" role="status">{{ $aviso }}</p>
    @endif

    {{-- Pendientes de aprobar (solo admin, si hay) --}}
    @if ($pendientes->isNotEmpty())
        <section class="space-y-2">
            <h3 class="text-lg font-semibold text-amber-800">Pendientes de aprobar ({{ $pendientes->count() }})</h3>
            @foreach ($pendientes as $turno)
                <article wire:key="pendiente-{{ $turno->id }}" class="bg-amber-50 border border-amber-200 rounded-lg p-4 space-y-2">
                    <p class="font-semibold text-gray-900">{{ $turno->cuandoTexto() }}</p>
                    <p class="text-sm text-gray-700">{{ $turno->servicio->nombre }} con {{ $turno->profesional->nombre() }} · {{ $turno->cliente->name }}</p>
                    <div class="flex gap-4">
                        <button type="button" wire:click="aprobar({{ $turno->id }})" class="inline-flex items-center gap-1 text-sm font-semibold text-green-700 hover:text-green-900"><x-icono nombre="check-circle" class="h-4 w-4" /> Aprobar</button>
                        <button type="button" wire:click="rechazar({{ $turno->id }})" wire:confirm="¿Rechazar el turno de {{ $turno->cliente->name }}?" class="inline-flex items-center gap-1 text-sm font-semibold text-red-600 hover:text-red-800"><x-icono nombre="x-circle" class="h-4 w-4" /> Rechazar</button>
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    {{-- Señas para devolver (Sprint 8, HU5, solo admin) --}}
    @if ($senasADevolver->isNotEmpty())
        <section class="space-y-2">
            <h3 class="text-lg font-semibold text-sky-800">Señas para devolver ({{ $senasADevolver->count() }})</h3>
            @foreach ($senasADevolver as $turno)
                <article wire:key="devolver-{{ $turno->id }}" class="bg-sky-50 border border-sky-200 rounded-lg p-4 space-y-2">
                    <p class="font-semibold text-gray-900">{{ $turno->cliente->name }} · {{ $turno->senaTexto() }}</p>
                    <p class="text-sm text-gray-700">{{ $turno->servicio->nombre }} con {{ $turno->profesional->nombre() }}, {{ $turno->cuandoTexto() }}. {{ match ($turno->cancelado_por) {
                        \App\Models\Turno::CANCELADO_POR_CLIENTE => 'Lo canceló a tiempo.',
                        \App\Models\Turno::CANCELADO_POR_VENCIMIENTO => 'Pagó tarde y el horario ya estaba ocupado.',
                        default => 'Lo canceló el negocio.',
                    } }}</p>
                    <p class="text-xs text-gray-600">Devolvésela por transferencia o en efectivo y después tocá el botón: le avisamos por email.</p>
                    <button type="button" wire:click="devolverSena({{ $turno->id }})" wire:confirm="¿Ya le devolviste {{ $turno->senaTexto() }} a {{ $turno->cliente->name }}?"
                            class="inline-flex items-center gap-1 text-sm font-semibold text-sky-700 hover:text-sky-900"><x-icono nombre="check-circle" class="h-4 w-4" /> Ya la devolví</button>
                </article>
            @endforeach
        </section>
    @endif

    <section class="space-y-3">
        {{-- Navegación por días --}}
        <div class="flex items-center justify-between gap-2">
            <button type="button" wire:click="diaAnterior" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-gray-700 hover:bg-gray-50" aria-label="Día anterior">&larr;</button>
            <div class="text-center">
                <p class="text-lg font-semibold text-gray-900">{{ $diaTexto($dia) }}</p>
                @if ($esHoy)
                    <p class="text-xs text-marca-600 font-medium">Hoy</p>
                @else
                    <button type="button" wire:click="hoy" class="text-xs text-marca-600 hover:text-marca-800 font-medium">Ir a hoy</button>
                @endif
            </div>
            <button type="button" wire:click="diaSiguiente" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-gray-700 hover:bg-gray-50" aria-label="Día siguiente">&rarr;</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <x-input-label for="fecha" value="Ir a la fecha" />
                <input type="date" id="fecha" value="{{ $dia->toDateString() }}" wire:change="irA($event.target.value)"
                       class="mt-1 block w-full border-gray-300 focus:border-marca-500 focus:ring-marca-500 rounded-md shadow-sm">
            </div>
            @if ($esAdmin)
                <div>
                    <x-input-label for="profesionalId" value="Profesional" />
                    <select id="profesionalId" wire:model.live="profesionalId"
                            class="mt-1 block w-full border-gray-300 focus:border-marca-500 focus:ring-marca-500 rounded-md shadow-sm">
                        <option value="">Todos</option>
                        @foreach ($profesionales as $p)
                            <option value="{{ $p->id }}">{{ $p->nombre() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        {{-- Cierres del negocio y ausencias de este día (Sprint 5) --}}
        @if ($bloqueos->isNotEmpty())
            <ul class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900 space-y-1">
                @foreach ($bloqueos as $bloqueo)
                    <li wire:key="bloqueo-{{ $bloqueo->id }}">
                        @if ($bloqueo->profesional_id)
                            <span class="font-semibold">{{ $esAdmin ? $bloqueo->profesional->nombre().' no atiende' : 'No atendés' }}</span>
                        @else
                            <span class="font-semibold">Negocio cerrado</span>
                        @endif
                        {{ $bloqueo->horarioTexto() }}@if ($bloqueo->motivo): {{ $bloqueo->motivo }}@endif
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Lista de espera del día (Sprint 8, HU2) --}}
        @if ($esperas->isNotEmpty())
            <details class="rounded-lg bg-marca-50 border border-marca-200 p-3 text-sm text-marca-900">
                <summary class="cursor-pointer font-semibold">
                    {{ $esperas->count() === 1 ? '1 persona espera' : $esperas->count().' personas esperan' }} un lugar este día
                </summary>
                <p class="mt-1 text-xs text-marca-800">Si se libera un horario, les llega un email solo. El primero que reserva se lo queda.</p>
                <ul class="mt-2 space-y-1">
                    @foreach ($esperas as $espera)
                        <li wire:key="espera-{{ $espera->id }}">
                            {{ $espera->cliente->name }} · {{ $espera->servicio->nombre }} con {{ $espera->conQuienTexto() }}
                            @if ($espera->cliente->telefono) · {{ $espera->cliente->telefono }}@endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif

        {{-- Lista / Columnas (Sprint 7, HU5) --}}
        <div class="flex items-center justify-between gap-3">
            <p class="text-sm text-gray-600">{{ $turnos->reject->estaCancelado()->count() }} {{ $turnos->reject->estaCancelado()->count() === 1 ? 'turno' : 'turnos' }}</p>
            <div class="inline-flex rounded-lg bg-gray-200 p-1 text-sm font-medium" role="group" aria-label="Cómo ver la agenda">
                @foreach ([\App\Livewire\Agenda::LISTA => ['Lista', 'clipboard-document-list'], \App\Livewire\Agenda::COLUMNAS => ['Columnas', 'user-group']] as $opcion => [$texto, $icono])
                    <button type="button" wire:click="cambiarVista('{{ $opcion }}')" aria-pressed="{{ $vista === $opcion ? 'true' : 'false' }}"
                            @class([
                                'inline-flex items-center gap-1 rounded-md px-3 py-1.5',
                                'bg-white text-marca-700 shadow' => $vista === $opcion,
                                'text-gray-600 hover:text-gray-900' => $vista !== $opcion,
                            ])>
                        <x-icono :nombre="$icono" class="h-4 w-4" /> {{ $texto }}
                    </button>
                @endforeach
            </div>
        </div>

        @if ($grilla)
            @include('livewire.partials.agenda-columnas')
        @else
            {{-- Turnos del día --}}
            @forelse ($turnos as $turno)
                @include('livewire.partials.turno-agenda')
            @empty
                <div class="bg-white shadow sm:rounded-lg p-4">
                    <p class="text-gray-600">No hay turnos este día.</p>
                </div>
            @endforelse
        @endif
    </section>
</div>
