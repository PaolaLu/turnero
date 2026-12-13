{{-- Reservar turno (Sprint 3, HU3). Mobile-first: una columna, botones grandes para el dedo. --}}
@php
    $boton = 'w-full text-left rounded-lg border px-4 py-3 bg-white hover:border-marca-500 hover:bg-marca-50 focus:outline-none focus:ring-2 focus:ring-marca-500';
    $chip = 'rounded-lg border px-3 py-3 text-center bg-white hover:border-marca-500 hover:bg-marca-50 focus:outline-none focus:ring-2 focus:ring-marca-500';
    // Paso actual (1 a 5) para el encabezado
    $paso = match (true) {
        ! $servicio => 1,
        ! $this->profesional => 2,
        ! $this->fecha => 3,
        ! $this->hora => 4,
        default => 5,
    };
    $titulos = [1 => 'Elegí el servicio', 2 => 'Elegí con quién', 3 => 'Elegí el día', 4 => 'Elegí la hora', 5 => 'Revisá y confirmá'];
@endphp

<div class="space-y-4">
    @if ($turno)
        {{-- Turno reservado --}}
        <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
            @if ($turno->esperandoPago())
                {{-- Sprint 8, HU4: falta pagar la seña --}}
                <h3 class="text-lg font-semibold text-amber-700">Falta un paso: pagá la seña</h3>
                <p class="text-sm text-gray-600">Te guardamos el horario hasta las <strong>{{ $turno->sena_vence_at->format('H:i') }}</strong>. Si no pagás antes, se libera.</p>
            @elseif ($turno->estaPendiente())
                <h3 class="text-lg font-semibold text-amber-700">Pedido de turno enviado</h3>
                <p class="text-sm text-gray-600">El negocio lo tiene que confirmar. Lo vas a ver en "Mis turnos".</p>
            @else
                <h3 class="text-lg font-semibold text-green-700">¡Turno reservado!</h3>
            @endif

            <dl class="divide-y divide-gray-100 text-sm">
                <div class="py-2 flex justify-between gap-4"><dt class="text-gray-500">Servicio</dt><dd class="font-medium text-right">{{ $turno->servicio->nombre }}</dd></div>
                <div class="py-2 flex justify-between gap-4"><dt class="text-gray-500">Con</dt><dd class="font-medium text-right">{{ $turno->profesional->nombre() }}</dd></div>
                <div class="py-2 flex justify-between gap-4"><dt class="text-gray-500">Cuándo</dt><dd class="font-medium text-right">{{ $turno->cuandoTexto() }}</dd></div>
                @if ($turno->precioTexto())
                    <div class="py-2 flex justify-between gap-4"><dt class="text-gray-500">Precio</dt><dd class="font-medium text-right">{{ $turno->precioTexto() }}</dd></div>
                @endif
            </dl>

            @if ($negocio->direccion)
                <p class="text-sm text-gray-600">Te esperamos en {{ $negocio->direccion }}.</p>
            @endif

            @if ($turno->esperandoPago())
                <dl class="divide-y divide-gray-100 text-sm">
                    <div class="py-2 flex justify-between gap-4"><dt class="text-gray-500">Seña a pagar ahora</dt><dd class="font-semibold text-right">{{ $turno->senaTexto() }}</dd></div>
                </dl>
                <a href="{{ route('sena.pagar', $turno) }}" class="inline-flex w-full justify-center px-4 py-3 rounded-lg bg-sky-500 text-white font-semibold hover:bg-sky-600">Pagar seña con Mercado Pago</a>
            @endif

            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('mis-turnos') }}" class="inline-flex justify-center px-4 py-3 rounded-lg bg-marca-600 text-white font-semibold hover:bg-marca-700">Ver mis turnos</a>
                <button type="button" wire:click="otraReserva" class="inline-flex justify-center px-4 py-3 rounded-lg border border-gray-300 bg-white font-semibold text-gray-800 hover:bg-gray-50">Reservar otro turno</button>
            </div>
        </section>
    @elseif ($topeAlcanzado)
        <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6">
            <p class="text-gray-800">Ya tenés {{ $negocio->turnos_futuros_maximo }} {{ $negocio->turnos_futuros_maximo === 1 ? 'turno reservado' : 'turnos reservados' }}, que es el máximo.</p>
            <p class="mt-1 text-sm text-gray-600">Vas a poder reservar otro cuando pase alguno o si cancelás uno.</p>
            <a href="{{ route('mis-turnos') }}" class="mt-3 inline-block text-sm font-medium text-marca-600 hover:text-marca-800">Ver mis turnos</a>
        </section>
    @elseif ($servicios->isEmpty())
        <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6">
            <p class="text-gray-800">Todavía no hay servicios para reservar online.</p>
            @if ($negocio->telefono)
                <p class="mt-1 text-sm text-gray-600">Podés pedir tu turno al {{ $negocio->telefono }}.</p>
            @endif
        </section>
    @else
        <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-marca-600">Paso {{ $paso }} de 5</p>
                    <h3 class="text-lg font-semibold text-gray-900">{{ $titulos[$paso] }}</h3>
                </div>
                @if ($paso > 1)
                    <button type="button" wire:click="volver" class="text-sm font-medium text-marca-600 hover:text-marca-800">&larr; Volver</button>
                @endif
            </div>

            {{-- Lo que ya eligió --}}
            @if ($paso > 1)
                <dl class="rounded-lg bg-gray-50 p-3 text-sm space-y-1">
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">Servicio</dt><dd class="font-medium text-right">{{ $servicio->nombre }} · {{ $servicio->duracionTexto() }}</dd></div>
                    @if ($nombreProfesional)
                        <div class="flex justify-between gap-4"><dt class="text-gray-500">Con</dt><dd class="font-medium text-right">{{ $nombreProfesional }}</dd></div>
                    @endif
                    @if ($this->fecha)
                        <div class="flex justify-between gap-4"><dt class="text-gray-500">Día</dt><dd class="font-medium text-right">{{ \App\Livewire\ReservarTurno::diaTexto(\Carbon\CarbonImmutable::parse($this->fecha)) }}</dd></div>
                    @endif
                    @if ($this->hora)
                        <div class="flex justify-between gap-4"><dt class="text-gray-500">Hora</dt><dd class="font-medium text-right">{{ $this->hora }}</dd></div>
                    @endif
                </dl>
            @endif

            @if ($aviso)
                <p class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-800" role="alert">{{ $aviso }}</p>
            @endif

            @switch($paso)
                @case(1)
                    <ul class="space-y-2">
                        @foreach ($servicios as $s)
                            <li>
                                <button type="button" wire:click="elegirServicio({{ $s->id }})" class="{{ $boton }}">
                                    <span class="flex justify-between gap-4">
                                        <span class="font-medium text-gray-900">{{ $s->nombre }}</span>
                                        @if ($s->precioTexto())
                                            <span class="font-semibold text-gray-900">{{ $s->precioTexto() }}</span>
                                        @endif
                                    </span>
                                    <span class="block text-sm text-gray-500">{{ $s->duracionTexto() }}@if ($s->descripcion) · {{ $s->descripcion }}@endif</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    @break

                @case(2)
                    <ul class="space-y-2">
                        @foreach ($opcionesProfesional as $valor => $nombre)
                            <li>
                                <button type="button" wire:click="elegirProfesional('{{ $valor }}')" class="{{ $boton }}">
                                    <span class="font-medium text-gray-900">{{ $nombre }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    @break

                @case(3)
                    @if ($dias->isEmpty())
                        <p class="text-sm text-gray-600">No hay días con horarios libres en los próximos {{ $negocio->dias_maximos }} días. Probá con otro profesional o servicio.</p>
                    @else
                        <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                            @foreach ($dias as $dia)
                                <button type="button" wire:click="elegirDia('{{ $dia->toDateString() }}')" wire:key="dia-{{ $dia->toDateString() }}" class="{{ $chip }}">
                                    <span class="block text-xs text-gray-500">{{ \App\Models\HorarioAtencion::DIAS[$dia->dayOfWeekIso] }}</span>
                                    <span class="block font-semibold text-gray-900">{{ $dia->format('j/n') }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    @if ($negocio->lista_de_espera)
                        @include('livewire.partials.lista-de-espera-reserva')
                    @endif
                    @break

                @case(4)
                    @if ($horarios->isEmpty())
                        <p class="text-sm text-gray-600">Ya no quedan horarios libres ese día. Volvé y elegí otro.</p>
                        {{-- Sprint 8, HU2: el día se llenó mientras elegía --}}
                        @if ($negocio->lista_de_espera)
                            @if ($avisoEspera)
                                <p @class(['rounded-lg p-3 text-sm', 'bg-green-50 border border-green-200 text-green-800' => $anotadoEnEspera, 'bg-amber-50 border border-amber-200 text-amber-800' => ! $anotadoEnEspera]) role="status">{{ $avisoEspera }}</p>
                            @endif
                            @unless ($anotadoEnEspera)
                                <button type="button" wire:click="anotarEnEspera('{{ $this->fecha }}')"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-marca-600 hover:text-marca-800"><x-icono nombre="clock" class="h-4 w-4" /> Avisarme si se libera un lugar ese día</button>
                            @endunless
                        @endif
                    @else
                        <div class="grid grid-cols-4 sm:grid-cols-6 gap-2">
                            @foreach ($horarios as $h)
                                <button type="button" wire:click="elegirHora('{{ $h }}')" wire:key="hora-{{ $h }}" class="{{ $chip }} font-semibold text-gray-900">{{ $h }}</button>
                            @endforeach
                        </div>
                    @endif
                    @break

                @case(5)
                    <div class="space-y-3">
                        @php $sena = $negocio->cobraSena() ? $negocio->senaPara($servicio->precio) : null; @endphp
                        @if ($sena)
                            {{-- Sprint 8, HU4 --}}
                            <p class="text-sm text-gray-600">Precio: <span class="font-semibold text-gray-900">{{ $servicio->precioTexto() }}</span>. Para reservar pagás una seña de <span class="font-semibold text-gray-900">{{ \App\Models\Servicio::formatearPrecio($sena) }}</span> con Mercado Pago; el resto, en el local.</p>
                            <p class="text-xs text-gray-500">Tenés {{ $negocio->sena_minutos_para_pagar }} minutos para pagar. @if ($negocio->sena_devolucion === \App\Models\Negocio::DEVOLVER_A_TIEMPO) Si cancelás a tiempo, te la devolvemos. @else La seña no se devuelve. @endif</p>
                        @elseif ($servicio->precioTexto())
                            <p class="text-sm text-gray-600">Precio: <span class="font-semibold text-gray-900">{{ $servicio->precioTexto() }}</span> (se abona en el local).</p>
                        @endif
                        @if ($negocio->confirmacionManual())
                            <p class="text-sm text-gray-600">El negocio va a confirmar tu turno.</p>
                        @endif
                        @if ($negocio->cliente_puede_cancelar)
                            <p class="text-sm text-gray-600">Podés cancelarlo hasta {{ $negocio->horas_para_cancelar }} {{ $negocio->horas_para_cancelar === 1 ? 'hora' : 'horas' }} antes.</p>
                        @endif
                        @unless (auth()->user()->telefono)
                            {{-- Clientes viejos sin teléfono: se pide una sola vez y queda en su cuenta --}}
                            <div>
                                <x-input-label for="telefono" value="Tu teléfono celular" />
                                <x-text-input id="telefono" type="tel" wire:model="telefono" class="mt-1 block w-full" autocomplete="tel" inputmode="tel" maxlength="20" placeholder="11 2345 6789" />
                                <p class="mt-1 text-xs text-gray-500">Con código de área, sin 0 ni 15. El negocio lo usa para avisarte por tu turno.</p>
                                <x-input-error :messages="$errors->get('telefono')" class="mt-2" />
                            </div>
                        @endunless
                        <button type="button" wire:click="confirmar" wire:loading.attr="disabled"
                                class="w-full inline-flex justify-center px-4 py-3 rounded-lg bg-marca-600 text-white font-semibold hover:bg-marca-700 disabled:opacity-50">
                            {{ $sena ? 'Reservar y pagar la seña' : 'Confirmar turno' }}
                        </button>
                    </div>
                    @break
            @endswitch
        </section>
    @endif
</div>
