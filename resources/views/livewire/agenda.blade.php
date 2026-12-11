{{-- Agenda por día (Sprint 3, HU5). Mobile-first: una tarjeta por turno. --}}
@php
    $diaTexto = fn ($d) => \App\Models\HorarioAtencion::DIAS[$d->dayOfWeekIso].' '.$d->format('j/n');
@endphp

<div class="space-y-6">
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

        {{-- Turnos del día --}}
        @forelse ($turnos as $turno)
            <article wire:key="turno-{{ $turno->id }}" @class(['bg-white shadow sm:rounded-lg p-4 space-y-1', 'opacity-60' => $turno->estaCancelado()])>
                <div class="flex items-start justify-between gap-4">
                    <p class="font-semibold text-gray-900">{{ $turno->inicio->format('H:i') }} a {{ $turno->fin->format('H:i') }}</p>
                    <x-estado-turno :turno="$turno" />
                </div>
                <p class="text-sm text-gray-800">{{ $turno->servicio->nombre }}@if ($esAdmin) · con {{ $turno->profesional->nombre() }}@endif</p>
                @if ($turno->cuandoAnteriorTexto() && ! $turno->estaCancelado())
                    <p class="text-xs text-marca-700">Reprogramado. Antes era el {{ $turno->cuandoAnteriorTexto() }}.</p>
                @endif
                <p class="text-sm text-gray-600">
                    {{ $turno->cliente->name }} ·
                    @if ($turno->cliente->telefono)
                        {{ $turno->cliente->telefono }}
                    @else
                        <a href="mailto:{{ $turno->cliente->email }}" class="text-marca-600 hover:underline break-all">{{ $turno->cliente->email }}</a>
                    @endif
                </p>
                @if ($turno->cliente->telefono)
                    {{-- Contacto rápido (Sprint 4, HU1): llamar o abrir WhatsApp, sin costo ni API --}}
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                        <a href="tel:{{ $turno->cliente->telefonoParaLlamar() }}" class="inline-flex items-center gap-1 font-medium text-marca-600 hover:text-marca-800"><x-icono nombre="phone" class="h-4 w-4" /> Llamar</a>
                        {{-- WhatsApp con mensaje listo (Sprint 7, HU3): elegís el texto y se abre el chat del cliente --}}
                        @php $opcionesWhatsApp = \App\Support\WhatsApp::opcionesPara($turno); @endphp
                        <div x-data="{ abierto: false }" class="relative" x-on:click.outside="abierto = false" x-on:keydown.escape="abierto = false">
                            <button type="button" x-on:click="abierto = ! abierto" x-bind:aria-expanded="abierto"
                                    class="inline-flex items-center gap-1 font-medium text-green-700 hover:text-green-900">
                                <x-icono nombre="chat-bubble-left-right" class="h-4 w-4" /> WhatsApp
                            </button>
                            <div x-show="abierto" x-transition x-cloak
                                 class="absolute left-0 z-20 mt-2 w-60 rounded-lg bg-white py-1 shadow-lg ring-1 ring-gray-200">
                                @foreach ($opcionesWhatsApp as $tipo => $etiqueta)
                                    <a href="{{ $turno->cliente->whatsappUrl(\App\Support\WhatsApp::textoTurno($turno, $tipo, $negocio)) }}" target="_blank" rel="noopener"
                                       class="block px-4 py-2 text-sm text-gray-800 hover:bg-green-50">Mandar {{ mb_strtolower($etiqueta) }}</a>
                                @endforeach
                                <a href="{{ $turno->cliente->whatsappUrl() }}" target="_blank" rel="noopener"
                                   class="block px-4 py-2 text-sm text-gray-600 hover:bg-gray-50">Solo abrir el chat</a>
                            </div>
                        </div>
                        <a href="mailto:{{ $turno->cliente->email }}" class="inline-flex items-center gap-1 font-medium text-gray-600 hover:text-gray-800"><x-icono nombre="envelope" class="h-4 w-4" /> Email</a>
                    </div>
                @endif
                @if ($turno->estaCancelado())
                    <p class="text-xs text-gray-500">Cancelado por {{ $turno->cancelado_por === \App\Models\Turno::CANCELADO_POR_CLIENTE ? 'el cliente' : 'el negocio' }}.</p>
                @elseif ($esAdmin)
                    <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1">
                        @if ($turno->estaPendiente())
                            <button type="button" wire:click="aprobar({{ $turno->id }})" class="inline-flex items-center gap-1 text-sm font-semibold text-green-700 hover:text-green-900"><x-icono nombre="check-circle" class="h-4 w-4" /> Aprobar</button>
                            <button type="button" wire:click="rechazar({{ $turno->id }})" wire:confirm="¿Rechazar el turno de {{ $turno->cliente->name }}?" class="inline-flex items-center gap-1 text-sm font-semibold text-red-600 hover:text-red-800"><x-icono nombre="x-circle" class="h-4 w-4" /> Rechazar</button>
                        @endif
                        @if ($turno->sePuedeReprogramar() && $reprogramandoId !== $turno->id)
                            <button type="button" wire:click="abrirReprogramar({{ $turno->id }})" class="inline-flex items-center gap-1 text-sm font-semibold text-marca-600 hover:text-marca-800"><x-icono nombre="arrow-path" class="h-4 w-4" /> Reprogramar</button>
                        @endif
                        @unless ($turno->estaPendiente())
                            <button type="button" wire:click="cancelar({{ $turno->id }})" wire:confirm="¿Cancelar el turno de {{ $turno->cliente->name }} a las {{ $turno->inicio->format('H:i') }}?" class="inline-flex items-center gap-1 text-sm font-medium text-red-600 hover:text-red-800"><x-icono nombre="x-circle" class="h-4 w-4" /> Cancelar turno</button>
                        @endunless
                    </div>
                    @if ($reprogramar && $reprogramandoId === $turno->id)
                        @include('livewire.partials.reprogramar-turno', $reprogramar)
                    @endif
                @endif
            </article>
        @empty
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-gray-600">No hay turnos este día.</p>
            </div>
        @endforelse
    </section>
</div>
