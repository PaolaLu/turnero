{{--
    Pago simulado de la seña (Sprint 8, HU4). Solo con TURNERO_MP_SIMULADO=true y fuera de producción.
    Reemplaza a la pantalla de Mercado Pago para probar el flujo completo en Laragon sin plata real.
--}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mercado Pago (simulado)</h2>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-md mx-auto px-4 sm:px-6 lg:px-8">
            <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
                <p class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">
                    Esta es una pantalla de prueba. En el sistema real, acá se abre Mercado Pago.
                </p>
                <div>
                    <p class="text-sm text-gray-600">Seña de {{ $turno->servicio->nombre }} con {{ $turno->profesional->nombre() }}</p>
                    <p class="text-sm text-gray-600">{{ $turno->cuandoTexto() }}</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ $turno->senaTexto() }}</p>
                </div>
                <form method="POST" action="{{ route('sena.simular', $turno) }}" class="flex flex-col gap-3">
                    @csrf
                    <button name="resultado" value="aprobado" class="inline-flex justify-center px-4 py-3 rounded-lg bg-sky-500 text-white font-semibold hover:bg-sky-600">Aprobar pago</button>
                    <button name="resultado" value="rechazado" class="inline-flex justify-center px-4 py-3 rounded-lg border border-gray-300 bg-white font-semibold text-gray-800 hover:bg-gray-50">Rechazar pago</button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
