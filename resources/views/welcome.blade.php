@php
    $negocio = \App\Models\Negocio::actual();
    $semana = \App\Models\HorarioAtencion::semana();
    // Vidriera: solo lo activo, y solo servicios que hace algún profesional activo.
    // De los profesionales se muestra nombre y descripción, nunca el email.
    $servicios = \App\Models\Servicio::ofrecidos()->ordenados()->get();
    // Feriados y cierres del negocio de los próximos 30 días (Sprint 5, HU1). Las ausencias de un profesional no se muestran.
    $cierres = \App\Models\Bloqueo::delNegocio()->entreDias(today(), today()->addDays(30))->ordenados()->get();
    $profesionales = \App\Models\Profesional::activos()->with('user:id,name')->get()->sortBy(fn ($p) => mb_strtolower($p->user->name))->values();
@endphp
{{--
    Página de inicio pública. Mobile-first: en el celular los botones ocupan todo el ancho.
    En el paso 5 el nombre, el logo y los horarios salen de la configuración del negocio.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="font-sans antialiased bg-gray-100 text-gray-900">
        <div class="min-h-screen flex flex-col">
            <header class="bg-white border-b border-gray-200">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                    <a href="{{ route('inicio') }}" class="flex items-center gap-2">
                        <x-application-logo class="h-8 w-8 text-marca-600" />
                        <span class="font-semibold">{{ $negocio->nombre }}</span>
                    </a>

                    @auth
                        <a href="{{ route('dashboard') }}" class="text-sm font-medium text-marca-600 hover:text-marca-800">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-medium text-marca-600 hover:text-marca-800">
                            {{ __('Log in') }}
                        </a>
                    @endauth
                </div>
            </header>

            {{-- Foto de portada (Sprint 7, HU1). En el paso 2 la vidriera se rediseña alrededor de ella. --}}
            @if ($negocio->portadaUrl())
                <div class="h-40 sm:h-64 w-full overflow-hidden bg-marca-700">
                    <img src="{{ $negocio->portadaUrl() }}" alt="Foto de {{ $negocio->nombre }}" class="h-full w-full object-cover">
                </div>
            @endif

            <main class="flex-1 flex items-center">
                <div class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-12 sm:py-20 text-center">
                    <x-application-logo class="mx-auto h-20 w-20 text-marca-600" />

                    <h1 class="mt-6 text-3xl sm:text-5xl font-bold tracking-tight">
                        Reservá tu turno online
                    </h1>
                    <p class="mt-4 text-base sm:text-lg text-gray-600 max-w-xl mx-auto">
                        {{ $negocio->descripcion ?: 'Elegí el servicio, el profesional y el horario que más te convenga, desde el celular o la compu.' }}
                    </p>

                    <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center max-w-sm sm:max-w-none mx-auto">
                        {{-- "Reservar turno" para visitantes y clientes (al visitante lo lleva a ingresar o crear cuenta) --}}
                        @if (! auth()->check() || auth()->user()->isCliente())
                            <a href="{{ route('reservar') }}"
                               class="inline-flex justify-center items-center px-6 py-3 rounded-lg bg-marca-600 text-white font-semibold hover:bg-marca-700 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
                                Reservar turno
                            </a>
                        @endif
                        @auth
                            <a href="{{ route('dashboard') }}"
                               class="inline-flex justify-center items-center px-6 py-3 rounded-lg bg-white text-gray-800 font-semibold border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
                                Ir a mi cuenta
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="inline-flex justify-center items-center px-6 py-3 rounded-lg bg-white text-gray-800 font-semibold border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
                                Ya tengo cuenta
                            </a>
                        @endauth
                    </div>

                    {{-- Servicios ofrecidos (activos y con profesional), en el orden que eligió el admin --}}
                    @if ($servicios->isNotEmpty())
                        <section class="mt-12 max-w-2xl mx-auto text-left">
                            <h2 class="text-xl font-semibold mb-3">Servicios</h2>
                            <ul class="bg-white rounded-lg shadow-sm divide-y divide-gray-100">
                                @foreach ($servicios as $servicio)
                                    <li class="p-4 flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <p class="font-medium">{{ $servicio->nombre }}</p>
                                            @if ($servicio->descripcion)
                                                <p class="text-sm text-gray-600">{{ $servicio->descripcion }}</p>
                                            @endif
                                            <p class="text-sm text-gray-500">{{ $servicio->duracionTexto() }}</p>
                                        </div>
                                        @if ($servicio->precioTexto())
                                            <p class="shrink-0 font-semibold text-gray-900">{{ $servicio->precioTexto() }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    {{-- Quiénes atienden (profesionales activos) --}}
                    @if ($profesionales->isNotEmpty())
                        <section class="mt-8 max-w-2xl mx-auto text-left">
                            <h2 class="text-xl font-semibold mb-3">Quiénes atienden</h2>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($profesionales as $profesional)
                                    <li class="bg-white rounded-lg shadow-sm p-4 flex items-center gap-3">
                                        {{-- Inicial del nombre como avatar (todavía no hay fotos) --}}
                                        <span class="h-10 w-10 shrink-0 rounded-full bg-marca-100 text-marca-700 font-semibold flex items-center justify-center" aria-hidden="true">
                                            {{ mb_strtoupper(mb_substr($profesional->user->name, 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-medium">{{ $profesional->user->name }}</p>
                                            @if ($profesional->descripcion)
                                                <p class="text-sm text-gray-600">{{ $profesional->descripcion }}</p>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    {{-- Próximos feriados y cierres (se cargan en "Feriados y cierres") --}}
                    @if ($cierres->isNotEmpty())
                        <section class="mt-8 max-w-2xl mx-auto text-left bg-amber-50 border border-amber-200 rounded-lg p-4">
                            <h2 class="font-semibold mb-2 text-amber-900">Días y horarios en que no atendemos</h2>
                            <ul class="text-sm space-y-1 text-amber-900">
                                @foreach ($cierres as $cierre)
                                    <li>
                                        <span class="font-medium">{{ $cierre->cuandoTexto() }}</span>@if ($cierre->motivo): {{ $cierre->motivo }}@endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    {{-- Horarios y contacto del negocio (se cargan en "Mi negocio") --}}
                    <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-4 text-left max-w-2xl mx-auto">
                        {{-- Se muestra solo si el negocio cargó al menos una franja --}}
                        @if ($semana->contains('abierto', true))
                            <section class="bg-white rounded-lg shadow-sm p-4">
                                <h2 class="font-semibold mb-2">Horarios de atención</h2>
                                <dl class="text-sm space-y-1">
                                    @foreach ($semana as $dia)
                                        <div class="flex justify-between gap-4">
                                            <dt class="text-gray-600">{{ $dia['dia'] }}</dt>
                                            <dd class="text-right {{ $dia['abierto'] ? 'text-gray-900' : 'text-gray-400' }}">{{ $dia['texto'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </section>
                        @endif

                        @if ($negocio->telefono || $negocio->email || $negocio->direccion)
                            <section class="bg-white rounded-lg shadow-sm p-4 text-sm space-y-2">
                                <h2 class="font-semibold text-base">Contacto</h2>
                                @if ($negocio->direccion)
                                    <p class="text-gray-700">{{ $negocio->direccion }}</p>
                                @endif
                                @if ($negocio->telefono)
                                    <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $negocio->telefono) }}" class="text-marca-600 hover:underline">{{ $negocio->telefono }}</a></p>
                                @endif
                                @if ($negocio->email)
                                    <p><a href="mailto:{{ $negocio->email }}" class="text-marca-600 hover:underline">{{ $negocio->email }}</a></p>
                                @endif
                            </section>
                        @endif
                    </div>
                </div>
            </main>

            <footer class="py-6 text-center text-sm text-gray-500">
                &copy; {{ date('Y') }} {{ $negocio->nombre }}
            </footer>
        </div>
        @livewireScripts
    </body>
</html>
