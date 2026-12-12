{{--
    Inicio del panel (Sprint 7, HU1): accesos rápidos con ícono según el rol.
    Mobile-first: una columna en el celular, dos o tres en la compu.
--}}
@php
    $usuario = Auth::user();

    // [ruta, ícono, título, descripción]
    $accesos = [];
    if ($usuario->isCliente()) {
        $accesos[] = ['reservar', 'plus-circle', 'Reservar turno', 'Elegí servicio, día y hora.'];
        $accesos[] = ['mis-turnos', 'clipboard-document-list', 'Mis turnos', 'Mirá, cambiá o cancelá tus turnos.'];
    }
    if ($usuario->isAdmin() || $usuario->isProfesional()) {
        $accesos[] = ['agenda', 'calendar-days', 'Agenda', 'Los turnos del día y los que faltan aprobar.'];
        $accesos[] = ['ausencias', 'user-minus', 'Ausencias', 'Días u horas en que no atendés.'];
    }
    if ($usuario->isAdmin()) {
        $accesos[] = ['admin.negocio', 'building-storefront', 'Mi negocio', 'Datos, imagen, horarios y reglas.'];
        $accesos[] = ['admin.servicios', 'tag', 'Servicios', 'Lo que ofrecés, con duración y precio.'];
        $accesos[] = ['admin.profesionales', 'user-group', 'Profesionales', 'Quién atiende y en qué horario.'];
        $accesos[] = ['admin.feriados', 'flag', 'Feriados y cierres', 'Días en que el negocio no abre.'];
        $accesos[] = ['admin.compartir', 'qr-code', 'Compartir mi negocio', 'Tu link, código QR y cartel para imprimir.'];
    }
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <p class="text-gray-700">Hola, {{ $usuario->name }}. ¿Qué querés hacer?</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($accesos as [$ruta, $icono, $titulo, $descripcion])
                    <a href="{{ route($ruta) }}"
                       class="group flex items-start gap-4 rounded-lg bg-white p-4 shadow-sm ring-1 ring-gray-100 hover:ring-marca-300 hover:shadow transition">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-marca-50 text-marca-600 group-hover:bg-marca-100">
                            <x-icono :nombre="$icono" class="h-6 w-6" />
                        </span>
                        <span class="min-w-0">
                            <span class="block font-semibold text-gray-900">{{ $titulo }}</span>
                            <span class="block text-sm text-gray-600">{{ $descripcion }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
