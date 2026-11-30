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
                        <x-application-logo class="h-8 w-8 text-indigo-600" />
                        <span class="font-semibold">{{ config('app.name') }}</span>
                    </a>

                    @auth
                        <a href="{{ route('dashboard') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            {{ __('Log in') }}
                        </a>
                    @endauth
                </div>
            </header>

            <main class="flex-1 flex items-center">
                <div class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-12 sm:py-20 text-center">
                    <x-application-logo class="mx-auto h-20 w-20 text-indigo-600" />

                    <h1 class="mt-6 text-3xl sm:text-5xl font-bold tracking-tight">
                        Reservá tu turno online
                    </h1>
                    <p class="mt-4 text-base sm:text-lg text-gray-600 max-w-xl mx-auto">
                        Elegí el servicio, el profesional y el horario que más te convenga, desde el celular o la compu.
                    </p>

                    <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center max-w-sm sm:max-w-none mx-auto">
                        @auth
                            <a href="{{ route('dashboard') }}"
                               class="inline-flex justify-center items-center px-6 py-3 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                Ir a mi cuenta
                            </a>
                        @else
                            <a href="{{ route('register') }}"
                               class="inline-flex justify-center items-center px-6 py-3 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                {{ __('Register') }}
                            </a>
                            <a href="{{ route('login') }}"
                               class="inline-flex justify-center items-center px-6 py-3 rounded-lg bg-white text-gray-800 font-semibold border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                Ya tengo cuenta
                            </a>
                        @endauth
                    </div>
                </div>
            </main>

            <footer class="py-6 text-center text-sm text-gray-500">
                &copy; {{ date('Y') }} {{ config('app.name') }}
            </footer>
        </div>
        @livewireScripts
    </body>
</html>
