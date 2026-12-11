{{--
    Compartir mi negocio (Sprint 7, HU4). Mobile-first: todo en una columna en el celular.
    Link de la vidriera con Copiar, QR para bajar o imprimir, y links directos por servicio.
--}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Compartir mi negocio</h2>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Link principal: la página de inicio (vidriera) --}}
            <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <x-icono nombre="share" class="h-6 w-6 text-marca-600" />
                    <h3 class="text-lg font-medium text-gray-900">Tu link</h3>
                </div>
                <p class="text-sm text-gray-600">
                    Ponelo en la bio de Instagram, en tu estado de WhatsApp o en Google Maps.
                    Tus clientes ven tus servicios y reservan desde ahí.
                </p>

                <x-boton-copiar :texto="$link" id="link-negocio" />

                <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                    <a href="{{ $link }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-medium text-marca-600 hover:text-marca-800">
                        <x-icono nombre="home" class="h-4 w-4" /> Ver mi página
                    </a>
                    <a href="https://wa.me/?text={{ rawurlencode('Reservá tu turno en '.$negocio->nombre.': '.$link) }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1 font-medium text-green-700 hover:text-green-900">
                        <x-icono nombre="chat-bubble-left-right" class="h-4 w-4" /> Mandar por WhatsApp
                    </a>
                </div>
            </section>

            {{-- Código QR del link --}}
            <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <x-icono nombre="qr-code" class="h-6 w-6 text-marca-600" />
                    <h3 class="text-lg font-medium text-gray-900">Código QR</h3>
                </div>
                <p class="text-sm text-gray-600">
                    Con la cámara del celular, el cliente escanea el código y abre tu página. Imprimilo para el mostrador o la vidriera del local.
                </p>

                <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                    <div class="mx-auto sm:mx-0 w-56 shrink-0 rounded-lg border border-gray-200 p-2 [&>svg]:h-auto [&>svg]:w-full" aria-label="Código QR de {{ $link }}" role="img">
                        {!! $qr !!}
                    </div>

                    <div class="flex flex-col gap-2 sm:w-56">
                        <a href="{{ route('admin.compartir.cartel') }}" target="_blank"
                           class="inline-flex justify-center items-center gap-2 rounded-md bg-marca-600 px-4 py-2 text-sm font-semibold text-white hover:bg-marca-700">
                            <x-icono nombre="printer" class="h-4 w-4" /> Imprimir cartel
                        </a>
                        @if ($pngDisponible)
                            <a href="{{ route('admin.compartir.qr', 'png') }}"
                               class="inline-flex justify-center items-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                <x-icono nombre="arrow-down-tray" class="h-4 w-4" /> Bajar imagen (PNG)
                            </a>
                        @endif
                        <a href="{{ route('admin.compartir.qr', 'svg') }}"
                           class="inline-flex justify-center items-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            <x-icono nombre="arrow-down-tray" class="h-4 w-4" /> Bajar para imprenta (SVG)
                        </a>
                    </div>
                </div>
            </section>

            {{-- Links directos por servicio --}}
            <section class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <x-icono nombre="tag" class="h-6 w-6 text-marca-600" />
                    <h3 class="text-lg font-medium text-gray-900">Links por servicio</h3>
                </div>
                <p class="text-sm text-gray-600">
                    Abren la reserva con el servicio ya elegido. Sirven para una publicación o una promo de un servicio en particular.
                </p>

                @forelse ($servicios as $item)
                    <div wire:key="servicio-{{ $item['servicio']->id }}" class="space-y-2 border-t border-gray-100 pt-4 first:border-0 first:pt-0">
                        <p class="font-medium text-gray-900">{{ $item['servicio']->nombre }}</p>
                        <x-boton-copiar :texto="$item['link']" id="link-servicio-{{ $item['servicio']->id }}" />
                        <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                            <a href="{{ route('admin.compartir.cartel', ['servicio' => $item['servicio']->id]) }}" target="_blank"
                               class="inline-flex items-center gap-1 font-medium text-marca-600 hover:text-marca-800">
                                <x-icono nombre="printer" class="h-4 w-4" /> Cartel con QR
                            </a>
                            <a href="{{ route('admin.compartir.qr', [$pngDisponible ? 'png' : 'svg', 'servicio' => $item['servicio']->id]) }}"
                               class="inline-flex items-center gap-1 font-medium text-marca-600 hover:text-marca-800">
                                <x-icono nombre="arrow-down-tray" class="h-4 w-4" /> Bajar QR
                            </a>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">
                        Todavía no hay servicios para ofrecer. Cargalos en <a href="{{ route('admin.servicios') }}" class="text-marca-600 hover:underline">Servicios</a> y asignales un profesional.
                    </p>
                @endforelse
            </section>
        </div>
    </div>
</x-app-layout>
