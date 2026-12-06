<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Estado del sistema</h2>
    </x-slot>

    {{-- Sprint 6, HU1: revisión de la instalación (lo mismo que "php artisan turnero:estado"). --}}
    <div class="py-6 sm:py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Sprint 6, HU2: versión nueva subida con cambios en la base --}}
            @if ($actualizacionesPendientes > 0)
                <div class="p-4 rounded-lg border bg-indigo-50 border-indigo-200 text-indigo-900">
                    <p class="font-medium">Hay una actualización para aplicar.</p>
                    <p class="text-sm mt-1">Se subió una versión nueva del sistema. Antes de aplicarla, hacé una copia de la base (hPanel &gt; Bases de datos &gt; phpMyAdmin &gt; Exportar).</p>
                    <form method="POST" action="{{ route('admin.estado.actualizar') }}" class="mt-3">
                        @csrf
                        <x-primary-button>Aplicar actualización</x-primary-button>
                    </form>
                </div>
            @endif

            @if (session('status') === 'actualizacion-aplicada')
                <div class="p-4 rounded-lg border bg-green-50 border-green-200 text-green-800">
                    <p class="font-medium">Actualización aplicada.</p>
                </div>
            @endif

            @error('actualizacion')
                <div class="p-4 rounded-lg border bg-red-50 border-red-200 text-red-800">
                    <p class="font-medium">{{ $message }}</p>
                </div>
            @enderror

            <div @class([
                'p-4 rounded-lg border',
                'bg-green-50 border-green-200 text-green-800' => $todoBien,
                'bg-red-50 border-red-200 text-red-800' => ! $todoBien,
            ])>
                @if ($todoBien)
                    <p class="font-medium">Todo listo para funcionar.</p>
                @else
                    <p class="font-medium">Hay puntos para corregir.</p>
                    <p class="text-sm mt-1">Seguí la ayuda de cada punto en rojo y después tocá "Volver a revisar".</p>
                @endif
            </div>

            <div class="bg-white shadow sm:rounded-lg divide-y divide-gray-100">
                @foreach ($chequeos as $chequeo)
                    <div class="p-4 flex gap-3" data-chequeo="{{ $chequeo['estado'] }}">
                        <span @class([
                            'shrink-0 inline-flex items-center justify-center rounded-full text-xs font-semibold px-2 h-6',
                            'bg-green-100 text-green-800' => $chequeo['estado'] === 'ok',
                            'bg-yellow-100 text-yellow-800' => $chequeo['estado'] === 'aviso',
                            'bg-red-100 text-red-800' => $chequeo['estado'] === 'error',
                        ])>{{ ['ok' => 'Bien', 'aviso' => 'Revisar', 'error' => 'Error'][$chequeo['estado']] }}</span>
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">{{ $chequeo['nombre'] }}</p>
                            <p class="text-sm text-gray-600 break-words">{{ $chequeo['detalle'] }}</p>
                            @if ($chequeo['ayuda'])
                                <p class="text-sm text-gray-800 mt-1">{{ $chequeo['ayuda'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('admin.estado') }}"
                   class="inline-flex justify-center items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                    Volver a revisar
                </a>

                <form method="POST" action="{{ route('admin.estado.email-prueba') }}">
                    @csrf
                    <x-primary-button class="w-full justify-center">Mandarme un email de prueba</x-primary-button>
                </form>
            </div>

            @if (session('status') === 'email-prueba-en-cola')
                <p class="text-sm text-gray-700">
                    Listo: el email a <strong>{{ Auth::user()->email }}</strong> está en la cola. Sale en la próxima
                    pasada del cron (1 o 2 minutos). Revisá también la carpeta de spam.
                </p>
            @endif
        </div>
    </div>
</x-app-layout>
