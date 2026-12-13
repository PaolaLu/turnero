{{--
    Tarjeta de un turno en la Agenda, con contacto y acciones (Sprint 3 a 7).
    Se usa en la vista Lista y debajo de la vista Columnas, al tocar un turno (Sprint 7, HU5).
    Variables: $turno, $esAdmin, $negocio, $reprogramandoId, $reprogramar, $miProfesionalId, $faltas.
--}}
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
    {{-- Sprint 8, HU4 y HU5: seña --}}
    @if ($turno->senaDevuelta())
        <p class="text-xs text-gray-600">Seña de {{ $turno->senaTexto() }} devuelta el {{ $turno->sena_devuelta_at->format('j/n') }}.</p>
    @elseif ($turno->estaCancelado() && $turno->senaPagada())
        <p class="text-xs {{ $esAdmin && $turno->senaADevolver($negocio) ? 'text-sky-800 font-medium' : 'text-gray-600' }}">
            {{ $turno->senaADevolver($negocio) ? 'Corresponde devolver la seña de '.$turno->senaTexto().'.' : 'La seña de '.$turno->senaTexto().' queda para el negocio.' }}
            @if ($esAdmin && $turno->senaADevolver($negocio))
                <button type="button" wire:click="devolverSena({{ $turno->id }})" wire:confirm="¿Devolverle {{ $turno->senaTexto() }} a {{ $turno->cliente->name }} por Mercado Pago?" class="font-semibold underline">Devolver seña</button>
            @endif
        </p>
    @elseif ($turno->senaPagada())
        <p class="text-xs font-medium text-green-800">Seña pagada {{ $turno->senaTexto() }} con Mercado Pago. Resta {{ $turno->restoTexto() }}.</p>
    @elseif ($turno->esperandoPago())
        <p class="text-xs text-amber-800">Seña de {{ $turno->senaTexto() }} sin pagar. Si no paga antes de las {{ $turno->sena_vence_at->format('H:i') }}, el horario se libera solo.</p>
    @endif
    @if (($faltas[$turno->cliente_id] ?? 0) > 0)
        {{-- Sprint 8, HU1 (D10): cuántas veces no vino este cliente, en cualquier turno --}}
        <p class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-800">
            <x-icono nombre="exclamation-triangle" class="h-4 w-4" />
            Faltó {{ $faltas[$turno->cliente_id] }} {{ $faltas[$turno->cliente_id] === 1 ? 'vez' : 'veces' }}
        </p>
    @endif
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
        <p class="text-xs text-gray-500">{{ match ($turno->cancelado_por) {
            \App\Models\Turno::CANCELADO_POR_CLIENTE => 'Cancelado por el cliente.',
            \App\Models\Turno::CANCELADO_POR_VENCIMIENTO => 'Se canceló solo: no pagó la seña a tiempo.',
            default => 'Cancelado por el negocio.',
        } }}</p>
    @else
        {{-- Sprint 8, HU1: "Atendido" / "No vino" desde que empieza el turno (admin o su profesional) --}}
        @if (($esAdmin || $turno->profesional_id === $miProfesionalId) && $turno->sePuedeMarcarAsistencia())
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1">
                @if ($turno->tieneAsistenciaMarcada())
                    <span class="text-xs text-gray-500">¿Te equivocaste? Podés corregirlo hasta hoy a la noche:</span>
                @endif
                @unless ($turno->estaCompletado())
                    <button type="button" wire:click="marcarAtendido({{ $turno->id }})" class="inline-flex items-center gap-1 text-sm font-semibold text-green-700 hover:text-green-900"><x-icono nombre="check-circle" class="h-4 w-4" /> Atendido</button>
                @endunless
                @unless ($turno->estaAusente())
                    <button type="button" wire:click="marcarNoVino({{ $turno->id }})" class="inline-flex items-center gap-1 text-sm font-semibold text-red-700 hover:text-red-900"><x-icono nombre="user-minus" class="h-4 w-4" /> No vino</button>
                @endunless
            </div>
        @endif
    @endif
    @if ($esAdmin && in_array($turno->estado, \App\Models\Turno::OCUPAN_HORARIO, true))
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
