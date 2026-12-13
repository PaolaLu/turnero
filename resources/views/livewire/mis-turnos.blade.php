{{-- Mis turnos (Sprint 3, HU4). Mobile-first: tarjetas en una columna. --}}
<div class="space-y-6">
    @if ($aviso)
        <p class="rounded-lg bg-marca-50 border border-marca-200 p-3 text-sm text-marca-800" role="status">{{ $aviso }}</p>
    @endif

    <section class="space-y-3">
        <div class="flex items-center justify-between gap-4">
            <h3 class="text-lg font-semibold text-gray-900">Próximos</h3>
            <a href="{{ route('reservar') }}" class="inline-flex items-center gap-1 text-sm font-medium text-marca-600 hover:text-marca-800">
                <x-icono nombre="plus-circle" /> Reservar turno
            </a>
        </div>

        @forelse ($proximos as $turno)
            <article wire:key="proximo-{{ $turno->id }}" class="bg-white shadow sm:rounded-lg p-4 space-y-2">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-900">{{ $turno->cuandoTexto() }}</p>
                        <p class="text-sm text-gray-600">{{ $turno->servicio->nombre }} con {{ $turno->profesional->nombre() }}</p>
                        @if ($turno->cuandoAnteriorTexto())
                            <p class="text-xs text-marca-700">Cambió de horario. Antes era el {{ $turno->cuandoAnteriorTexto() }}.</p>
                        @endif
                        @if ($turno->precioTexto())
                            <p class="text-sm text-gray-600">{{ $turno->precioTexto() }}</p>
                        @endif
                    </div>
                    <x-estado-turno :turno="$turno" para="cliente" />
                </div>

                {{-- Sprint 8, HU4: seña --}}
                @if ($turno->esperandoPago())
                    <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 space-y-2">
                        <p class="text-sm text-amber-900">Para confirmar el turno, pagá la seña de <strong>{{ $turno->senaTexto() }}</strong> antes de las <strong>{{ $turno->sena_vence_at->format('H:i') }}</strong>. Si no, el horario se libera.</p>
                        <a href="{{ route('sena.pagar', $turno) }}" class="inline-flex w-full justify-center px-4 py-3 rounded-lg bg-sky-500 text-white font-semibold hover:bg-sky-600">Pagar seña con Mercado Pago</a>
                    </div>
                @elseif ($turno->senaPagada())
                    <p class="text-sm text-green-800">Seña pagada: {{ $turno->senaTexto() }}. En el local abonás {{ $turno->restoTexto() }}.</p>
                @endif

                @if ($turno->clientePuedeReprogramar($negocio) || $turno->clientePuedeCancelar($negocio))
                    <div class="flex flex-wrap gap-x-4 gap-y-1">
                        {{-- Sprint 5, HU5: cambiar día u hora, con el mismo profesional --}}
                        @if ($turno->clientePuedeReprogramar($negocio) && $cambiandoId !== $turno->id)
                            <button type="button" wire:click="abrirCambio({{ $turno->id }})"
                                    class="inline-flex items-center gap-1 text-sm font-semibold text-marca-600 hover:text-marca-800"><x-icono nombre="arrow-path" class="h-4 w-4" /> Cambiar día u hora</button>
                        @endif
                        @if ($turno->clientePuedeCancelar($negocio))
                            <button type="button" wire:click="cancelar({{ $turno->id }})"
                                    wire:confirm="¿Seguro que querés cancelar el turno del {{ $turno->cuandoTexto() }}?@if ($turno->senaPagada()) {{ $negocio->sena_devolucion === \App\Models\Negocio::DEVOLVER_A_TIEMPO ? 'Te devolvemos la seña de '.$turno->senaTexto().'.' : 'La seña de '.$turno->senaTexto().' no se devuelve.' }}@endif"
                                    class="inline-flex items-center gap-1 text-sm font-medium text-red-600 hover:text-red-800"><x-icono nombre="x-circle" class="h-4 w-4" /> Cancelar turno</button>
                        @endif
                    </div>
                    @if ($cambio && $cambiandoId === $turno->id)
                        @include('livewire.partials.cambiar-mi-turno', $cambio)
                    @endif
                @else
                    <p class="text-xs text-gray-500">
                        Para cancelar o cambiar el turno, comunicate con el negocio
                        @if ($negocio->telefono)
                            al <a href="tel:{{ preg_replace('/[^0-9+]/', '', $negocio->telefono) }}" class="text-marca-600 hover:underline">{{ $negocio->telefono }}</a>
                        @endif
                    </p>
                @endif
            </article>
        @empty
            <div class="bg-white shadow sm:rounded-lg p-4">
                <p class="text-gray-600">No tenés turnos próximos.</p>
            </div>
        @endforelse

        @if ($proximos->isNotEmpty() && $negocio->cliente_puede_cancelar)
            <p class="text-xs text-gray-500">Podés {{ $negocio->reprogramaciones_cliente > 0 ? 'cancelar o cambiar el turno' : 'cancelar' }} hasta {{ $negocio->horas_para_cancelar }} {{ $negocio->horas_para_cancelar === 1 ? 'hora' : 'horas' }} antes del turno.</p>
        @endif
    </section>

    {{-- Sprint 8, HU2: lista de espera --}}
    @if ($esperas->isNotEmpty())
        <section class="space-y-3">
            <h3 class="text-lg font-semibold text-gray-900">En lista de espera</h3>
            <p class="text-sm text-gray-600">Si se libera un lugar, te llega un email. El primero que reserva se lo queda.</p>
            <ul class="bg-white shadow sm:rounded-lg divide-y divide-gray-100">
                @foreach ($esperas as $espera)
                    <li wire:key="espera-{{ $espera->id }}" class="p-4 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900">{{ $espera->diaTexto() }}</p>
                            <p class="text-sm text-gray-600">{{ $espera->servicio->nombre }} con {{ $espera->conQuienTexto() }}</p>
                            @if ($espera->avisado_at)
                                <p class="text-xs text-marca-700">Te avisamos que se liberó un lugar ({{ $espera->avisado_at->format('j/n H:i') }}).</p>
                            @endif
                        </div>
                        <button type="button" wire:click="borrarEspera({{ $espera->id }})"
                                wire:confirm="¿Salir de la lista de espera del {{ $espera->diaTexto() }}?"
                                class="shrink-0 inline-flex items-center gap-1 text-sm font-medium text-red-600 hover:text-red-800"><x-icono nombre="trash" class="h-4 w-4" /> Borrarme</button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($anteriores->isNotEmpty())
        <section class="space-y-3">
            <h3 class="text-lg font-semibold text-gray-900">Anteriores y cancelados</h3>
            <ul class="bg-white shadow sm:rounded-lg divide-y divide-gray-100">
                @foreach ($anteriores as $turno)
                    <li wire:key="anterior-{{ $turno->id }}" class="p-4 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-700">{{ $turno->cuandoTexto() }}</p>
                            <p class="text-sm text-gray-500">{{ $turno->servicio->nombre }} con {{ $turno->profesional->nombre() }}</p>
                            {{-- Sprint 8, HU5 --}}
                            @if ($turno->senaDevuelta())
                                <p class="text-xs text-gray-500">Te devolvimos la seña de {{ $turno->senaTexto() }}.</p>
                            @elseif ($turno->estaCancelado() && $turno->senaADevolver($negocio))
                                <p class="text-xs text-sky-800">El negocio te va a devolver la seña de {{ $turno->senaTexto() }}.</p>
                            @endif
                        </div>
                        <x-estado-turno :turno="$turno" para="cliente" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
