{{-- Mis turnos (Sprint 3, HU4). Mobile-first: tarjetas en una columna. --}}
<div class="space-y-6">
    @if ($aviso)
        <p class="rounded-lg bg-indigo-50 border border-indigo-200 p-3 text-sm text-indigo-800" role="status">{{ $aviso }}</p>
    @endif

    <section class="space-y-3">
        <div class="flex items-center justify-between gap-4">
            <h3 class="text-lg font-semibold text-gray-900">Próximos</h3>
            <a href="{{ route('reservar') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">+ Reservar turno</a>
        </div>

        @forelse ($proximos as $turno)
            <article wire:key="proximo-{{ $turno->id }}" class="bg-white shadow sm:rounded-lg p-4 space-y-2">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-900">{{ $turno->cuandoTexto() }}</p>
                        <p class="text-sm text-gray-600">{{ $turno->servicio->nombre }} con {{ $turno->profesional->nombre() }}</p>
                        @if ($turno->cuandoAnteriorTexto())
                            <p class="text-xs text-indigo-700">Cambió de horario. Antes era el {{ $turno->cuandoAnteriorTexto() }}.</p>
                        @endif
                        @if ($turno->precioTexto())
                            <p class="text-sm text-gray-600">{{ $turno->precioTexto() }}</p>
                        @endif
                    </div>
                    @if ($turno->estaPendiente())
                        <span class="shrink-0 rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-800">Falta confirmar</span>
                    @else
                        <span class="shrink-0 rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800">Confirmado</span>
                    @endif
                </div>

                @if ($turno->clientePuedeReprogramar($negocio) || $turno->clientePuedeCancelar($negocio))
                    <div class="flex flex-wrap gap-x-4 gap-y-1">
                        {{-- Sprint 5, HU5: cambiar día u hora, con el mismo profesional --}}
                        @if ($turno->clientePuedeReprogramar($negocio) && $cambiandoId !== $turno->id)
                            <button type="button" wire:click="abrirCambio({{ $turno->id }})"
                                    class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">Cambiar día u hora</button>
                        @endif
                        @if ($turno->clientePuedeCancelar($negocio))
                            <button type="button" wire:click="cancelar({{ $turno->id }})"
                                    wire:confirm="¿Seguro que querés cancelar el turno del {{ $turno->cuandoTexto() }}?"
                                    class="text-sm font-medium text-red-600 hover:text-red-800">Cancelar turno</button>
                        @endif
                    </div>
                    @if ($cambio && $cambiandoId === $turno->id)
                        @include('livewire.partials.cambiar-mi-turno', $cambio)
                    @endif
                @else
                    <p class="text-xs text-gray-500">
                        Para cancelar o cambiar el turno, comunicate con el negocio
                        @if ($negocio->telefono)
                            al <a href="tel:{{ preg_replace('/[^0-9+]/', '', $negocio->telefono) }}" class="text-indigo-600 hover:underline">{{ $negocio->telefono }}</a>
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

    @if ($anteriores->isNotEmpty())
        <section class="space-y-3">
            <h3 class="text-lg font-semibold text-gray-900">Anteriores y cancelados</h3>
            <ul class="bg-white shadow sm:rounded-lg divide-y divide-gray-100">
                @foreach ($anteriores as $turno)
                    <li wire:key="anterior-{{ $turno->id }}" class="p-4 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-700">{{ $turno->cuandoTexto() }}</p>
                            <p class="text-sm text-gray-500">{{ $turno->servicio->nombre }} con {{ $turno->profesional->nombre() }}</p>
                        </div>
                        @if ($turno->estaCancelado())
                            <span class="shrink-0 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600">
                                {{ $turno->cancelado_por === \App\Models\Turno::CANCELADO_POR_NEGOCIO ? 'Cancelado por el negocio' : 'Cancelado' }}
                            </span>
                        @else
                            <span class="shrink-0 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600">Pasado</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
