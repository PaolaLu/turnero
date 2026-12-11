@php
    $negocio = \App\Models\Negocio::actual();
    $semana = \App\Models\HorarioAtencion::semana();
    // Vidriera: solo lo activo, y solo servicios que hace algún profesional activo.
    // De los profesionales se muestra nombre y descripción, nunca el email.
    $servicios = \App\Models\Servicio::ofrecidos()->ordenados()->get();
    // Feriados y cierres del negocio de los próximos 30 días (Sprint 5, HU1). Las ausencias de un profesional no se muestran.
    $cierres = \App\Models\Bloqueo::delNegocio()->entreDias(today(), today()->addDays(30))->ordenados()->get();
    // Profesionales con los servicios que hacen (solo los que se ofrecen) (Sprint 7, HU2).
    $profesionales = \App\Models\Profesional::activos()
        ->with(['user:id,name', 'servicios' => fn ($q) => $q->ofrecidos()->ordenados()])
        ->get()->sortBy(fn ($p) => mb_strtolower($p->user->name))->values();

    // El botón "Reservar" se muestra a visitantes y clientes (al visitante lo lleva a ingresar o crear cuenta).
    $puedeReservar = ! auth()->check() || auth()->user()->isCliente();
    $hoy = $semana->get(now()->dayOfWeekIso);
    $portada = $negocio->portadaUrl();
@endphp
{{--
    Página de inicio pública: la "vidriera" del negocio (Sprint 7, HU2).
    Mobile-first: portada con el botón Reservar, tarjetas de servicios con link directo
    a la reserva, quiénes atienden, horarios, contacto con "Cómo llegar" y cierres.
    Los datos salen de "Mi negocio", "Servicios", "Profesionales" y "Feriados y cierres".
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['compartible' => true])
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <div class="min-h-screen flex flex-col">
            <header class="bg-white/95 backdrop-blur border-b border-gray-200 sticky top-0 z-20">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                    <a href="{{ route('inicio') }}" class="flex items-center gap-2 min-w-0">
                        <x-application-logo class="h-8 w-8 shrink-0 text-marca-600" />
                        <span class="font-semibold truncate">{{ $negocio->nombre }}</span>
                    </a>

                    @auth
                        <a href="{{ route('dashboard') }}" class="shrink-0 text-sm font-medium text-marca-600 hover:text-marca-800">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="shrink-0 text-sm font-medium text-marca-600 hover:text-marca-800">
                            {{ __('Log in') }}
                        </a>
                    @endauth
                </div>
            </header>

            <main class="flex-1">
                {{-- Portada: la foto del negocio (o un degradado con su color) y el botón principal --}}
                <section class="relative isolate overflow-hidden bg-gradient-to-br from-marca-600 to-marca-900">
                    @if ($portada)
                        <img src="{{ $portada }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover">
                        {{-- Oscurece la foto para que el texto blanco se lea siempre --}}
                        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-gray-900/80 via-gray-900/50 to-gray-900/30"></div>
                    @endif

                    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-12 sm:py-20 text-center text-white">
                        <div class="mx-auto h-20 w-20 rounded-2xl bg-white p-2 shadow-lg flex items-center justify-center">
                            <x-application-logo class="h-full w-full text-marca-600" />
                        </div>

                        <h1 class="mt-5 text-3xl sm:text-5xl font-bold tracking-tight">{{ $negocio->nombre }}</h1>
                        @if ($negocio->descripcion)
                            <p class="mt-3 text-base sm:text-lg text-white/90 max-w-xl mx-auto">{{ $negocio->descripcion }}</p>
                        @endif
                        <p class="mt-2 text-sm sm:text-base font-medium text-white/80">Reservá tu turno online</p>

                        {{-- Datos rápidos: si hoy abre y dónde queda --}}
                        <div class="mt-5 flex flex-wrap justify-center gap-2 text-sm">
                            @if ($semana->contains('abierto', true) && $hoy)
                                <span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/30">
                                    <x-icono nombre="clock" class="h-4 w-4" />
                                    Hoy: {{ $hoy['abierto'] ? $hoy['texto'] : 'cerrado' }}
                                </span>
                            @endif
                            @if ($negocio->direccion)
                                <a href="{{ $negocio->comoLlegarUrl() }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1 rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/30 hover:bg-white/25">
                                    <x-icono nombre="map-pin" class="h-4 w-4" />
                                    {{ $negocio->direccion }}
                                </a>
                            @endif
                        </div>

                        <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center max-w-sm sm:max-w-none mx-auto">
                            @if ($puedeReservar)
                                <a href="{{ route('reservar') }}"
                                   class="inline-flex justify-center items-center gap-2 px-8 py-3 rounded-lg bg-white text-marca-700 text-lg font-semibold shadow hover:bg-marca-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-marca-700">
                                    <x-icono nombre="calendar-days" class="h-6 w-6" />
                                    Reservar turno
                                </a>
                            @endif
                            @auth
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex justify-center items-center px-6 py-3 rounded-lg text-white font-semibold ring-1 ring-white/70 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white">
                                    Ir a mi cuenta
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                   class="inline-flex justify-center items-center px-6 py-3 rounded-lg text-white font-semibold ring-1 ring-white/70 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white">
                                    Ya tengo cuenta
                                </a>
                            @endauth
                        </div>
                    </div>
                </section>

                <div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-10">
                    {{-- Próximos feriados y cierres (se cargan en "Feriados y cierres"): arriba, para que nadie se los pierda --}}
                    @if ($cierres->isNotEmpty())
                        <section class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                            <h2 class="font-semibold mb-2 text-amber-900 flex items-center gap-2">
                                <x-icono nombre="exclamation-triangle" /> Días y horarios en que no atendemos
                            </h2>
                            <ul class="text-sm space-y-1 text-amber-900">
                                @foreach ($cierres as $cierre)
                                    <li>
                                        <span class="font-medium">{{ $cierre->cuandoTexto() }}</span>@if ($cierre->motivo): {{ $cierre->motivo }}@endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    {{-- Servicios ofrecidos (activos y con profesional), en el orden que eligió el admin --}}
                    @if ($servicios->isNotEmpty())
                        <section>
                            <h2 class="text-2xl font-bold mb-4">Servicios</h2>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach ($servicios as $servicio)
                                    <li class="bg-white rounded-xl shadow-sm ring-1 ring-gray-100 p-5 flex flex-col">
                                        <div class="flex items-start gap-3">
                                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-marca-50 text-marca-600" aria-hidden="true">
                                                <x-icono nombre="sparkles" class="h-6 w-6" />
                                            </span>
                                            <div class="min-w-0">
                                                <h3 class="font-semibold text-lg leading-tight">{{ $servicio->nombre }}</h3>
                                                @if ($servicio->descripcion)
                                                    <p class="mt-1 text-sm text-gray-600">{{ $servicio->descripcion }}</p>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="mt-4 flex items-center justify-between gap-3 text-sm">
                                            <span class="inline-flex items-center gap-1 text-gray-600">
                                                <x-icono nombre="clock" class="h-4 w-4" /> {{ $servicio->duracionTexto() }}
                                            </span>
                                            @if ($servicio->precioTexto())
                                                <span class="text-base font-semibold text-gray-900">{{ $servicio->precioTexto() }}</span>
                                            @endif
                                        </div>

                                        @if ($puedeReservar)
                                            {{-- Link directo: abre la reserva con este servicio ya elegido --}}
                                            <a href="{{ route('reservar', ['servicio' => $servicio->id]) }}"
                                               class="mt-4 inline-flex justify-center items-center gap-2 rounded-lg bg-marca-600 px-4 py-2 font-semibold text-white hover:bg-marca-700 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
                                                Reservar
                                                <span class="sr-only">{{ $servicio->nombre }}</span>
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    {{-- Quiénes atienden (profesionales activos) y qué servicios hace cada uno --}}
                    @if ($profesionales->isNotEmpty())
                        <section>
                            <h2 class="text-2xl font-bold mb-4">Quiénes atienden</h2>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach ($profesionales as $profesional)
                                    <li class="bg-white rounded-xl shadow-sm ring-1 ring-gray-100 p-4 flex items-start gap-3">
                                        {{-- Inicial del nombre como avatar (todavía no hay fotos) --}}
                                        <span class="h-12 w-12 shrink-0 rounded-full bg-marca-100 text-marca-700 text-lg font-semibold flex items-center justify-center" aria-hidden="true">
                                            {{ mb_strtoupper(mb_substr($profesional->user->name, 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold">{{ $profesional->user->name }}</p>
                                            @if ($profesional->descripcion)
                                                <p class="text-sm text-gray-600">{{ $profesional->descripcion }}</p>
                                            @endif
                                            @if ($profesional->servicios->isNotEmpty())
                                                <p class="mt-1 text-xs text-gray-500">{{ $profesional->servicios->pluck('nombre')->join(', ', ' y ') }}</p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    {{-- Horarios y contacto del negocio (se cargan en "Mi negocio") --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Se muestra solo si el negocio cargó al menos una franja --}}
                        @if ($semana->contains('abierto', true))
                            <section class="bg-white rounded-xl shadow-sm ring-1 ring-gray-100 p-5">
                                <h2 class="font-semibold text-lg mb-3 flex items-center gap-2">
                                    <x-icono nombre="clock" class="text-marca-600" /> Horarios de atención
                                </h2>
                                <dl class="text-sm space-y-1">
                                    @foreach ($semana as $numero => $dia)
                                        <div @class(['flex justify-between gap-4 rounded px-2 py-1', 'bg-marca-50 font-medium' => $numero === now()->dayOfWeekIso])>
                                            <dt class="text-gray-600">{{ $dia['dia'] }}</dt>
                                            <dd class="text-right {{ $dia['abierto'] ? 'text-gray-900' : 'text-gray-400' }}">{{ $dia['texto'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </section>
                        @endif

                        @if ($negocio->telefono || $negocio->whatsapp || $negocio->email || $negocio->direccion)
                            <section class="bg-white rounded-xl shadow-sm ring-1 ring-gray-100 p-5 text-sm space-y-3">
                                <h2 class="font-semibold text-lg flex items-center gap-2">
                                    <x-icono nombre="chat-bubble-left-right" class="text-marca-600" /> Contacto
                                </h2>
                                @if ($negocio->direccion)
                                    <div class="flex items-start gap-2">
                                        <x-icono nombre="map-pin" class="mt-0.5 text-gray-400" />
                                        <div>
                                            <p class="text-gray-700">{{ $negocio->direccion }}</p>
                                            <a href="{{ $negocio->comoLlegarUrl() }}" target="_blank" rel="noopener" class="font-medium text-marca-600 hover:underline">Cómo llegar</a>
                                        </div>
                                    </div>
                                @endif
                                @if ($negocio->telefono)
                                    <p class="flex items-center gap-2">
                                        <x-icono nombre="phone" class="text-gray-400" />
                                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $negocio->telefono) }}" class="text-marca-600 hover:underline">{{ $negocio->telefono }}</a>
                                    </p>
                                @endif
                                @if ($negocio->whatsappUrl())
                                    <p class="flex items-center gap-2">
                                        <x-icono nombre="chat-bubble-left-right" class="text-gray-400" />
                                        <a href="{{ $negocio->whatsappUrl() }}" target="_blank" rel="noopener" class="text-green-700 hover:underline">Escribinos por WhatsApp</a>
                                    </p>
                                @endif
                                @if ($negocio->email)
                                    <p class="flex items-center gap-2">
                                        <x-icono nombre="envelope" class="text-gray-400" />
                                        <a href="mailto:{{ $negocio->email }}" class="text-marca-600 hover:underline break-all">{{ $negocio->email }}</a>
                                    </p>
                                @endif
                            </section>
                        @endif
                    </div>

                    {{-- Cierre: otra invitación a reservar, para quien llegó hasta abajo --}}
                    @if ($puedeReservar && $servicios->isNotEmpty())
                        <section class="rounded-xl bg-marca-600 px-6 py-8 text-center text-white">
                            <h2 class="text-xl sm:text-2xl font-bold">¿Te reservamos un lugar?</h2>
                            <p class="mt-1 text-white/90">Elegí día y hora en menos de un minuto.</p>
                            <a href="{{ route('reservar') }}"
                               class="mt-5 inline-flex items-center gap-2 rounded-lg bg-white px-6 py-3 font-semibold text-marca-700 hover:bg-marca-50">
                                <x-icono nombre="calendar-days" /> Reservar turno
                            </a>
                        </section>
                    @endif
                </div>
            </main>

            {{-- Botón flotante de WhatsApp con mensaje listo (Sprint 7, HU3). Solo si el negocio cargó su número. --}}
            @if ($negocio->whatsappUrl())
                <a href="{{ $negocio->whatsappUrl() }}" target="_blank" rel="noopener"
                   class="fixed bottom-4 right-4 z-30 inline-flex items-center gap-2 rounded-full bg-[#1f7a47] px-4 py-3 font-semibold text-white shadow-lg hover:bg-[#17603a] focus:outline-none focus:ring-2 focus:ring-[#1f7a47] focus:ring-offset-2"
                   style="margin-bottom: env(safe-area-inset-bottom)">
                    {{-- Logo de WhatsApp (marca registrada de Meta, usado solo para identificar el canal) --}}
                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-6 w-6" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.48.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.43 9.43 0 0 1-4.8-1.32l-.35-.2-3.57.93.95-3.48-.22-.36a9.4 9.4 0 0 1-1.45-5.02c0-5.2 4.24-9.44 9.46-9.44 2.52 0 4.9.99 6.68 2.77a9.38 9.38 0 0 1 2.77 6.68c0 5.21-4.24 9.44-9.46 9.44m8.05-17.5A11.3 11.3 0 0 0 12.05.66C5.77.66.66 5.77.66 12.05c0 2 .52 3.96 1.52 5.69L.57 23.65l6.04-1.58a11.4 11.4 0 0 0 5.44 1.38h.01c6.28 0 11.39-5.11 11.39-11.39 0-3.04-1.18-5.9-3.34-8.06"/></svg>
                    <span>WhatsApp</span>
                </a>
            @endif

            <footer class="py-6 pb-20 text-center text-sm text-gray-500">
                &copy; {{ date('Y') }} {{ $negocio->nombre }}
            </footer>
        </div>
        @livewireScripts
    </body>
</html>
