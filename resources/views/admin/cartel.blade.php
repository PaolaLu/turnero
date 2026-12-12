{{--
    Cartel A4 para imprimir (Sprint 7, HU4): logo, nombre, "Reservá tu turno", QR y link.
    Página suelta (sin menú) para que al imprimir salga solo el cartel. Se abre en otra pestaña.
--}}
<!DOCTYPE html>
<html lang="es">
    <head>
        @include('partials.head', ['titulo' => 'Cartel para imprimir'])
        <style>
            @page { size: A4 portrait; margin: 12mm; }
            @media print {
                .no-imprimir { display: none !important; }
                body { background: #fff !important; }
                /* Que los colores de fondo salgan al imprimir */
                * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            }
        </style>
    </head>
    <body class="font-sans antialiased bg-gray-100 text-gray-900">
        <div class="no-imprimir max-w-2xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.compartir') }}" class="text-sm font-medium text-marca-600 hover:text-marca-800">&larr; Volver</a>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-2 rounded-md bg-marca-600 px-4 py-2 text-sm font-semibold text-white hover:bg-marca-700">
                <x-icono nombre="printer" class="h-4 w-4" /> Imprimir
            </button>
        </div>

        <main class="mx-auto max-w-2xl bg-white shadow print:shadow-none print:max-w-none">
            <div class="flex min-h-[260mm] flex-col items-center justify-between px-8 py-12 text-center">
                <div class="flex flex-col items-center">
                    <div class="h-24 w-24">
                        <x-application-logo class="h-full w-full text-marca-600" />
                    </div>
                    <p class="mt-4 text-3xl font-bold">{{ $negocio->nombre }}</p>
                </div>

                <div class="flex flex-col items-center">
                    <p class="text-5xl font-extrabold tracking-tight text-marca-700">Reservá tu turno</p>
                    @if ($servicio)
                        <p class="mt-2 text-2xl font-semibold text-gray-800">{{ $servicio->nombre }}</p>
                    @endif
                    <p class="mt-3 text-xl text-gray-600">Escaneá el código con la cámara del celular</p>

                    <div class="mt-8 w-80 rounded-2xl border-4 border-marca-600 p-4 [&>svg]:h-auto [&>svg]:w-full">
                        {!! $qr !!}
                    </div>
                </div>

                <div>
                    <p class="text-lg text-gray-600">o entrá a</p>
                    <p class="text-2xl font-semibold break-all">{{ $linkCorto }}</p>
                </div>
            </div>
        </main>
    </body>
</html>
