{{--
    Lista de espera en el paso "Elegí el día" de la reserva (Sprint 8, HU2).
    Los días completos no aparecen como botón: el cliente escribe el día que quiere y se anota.
    Variables: $esperaDesde, $esperaHasta, $avisoEspera, $anotadoEnEspera.
--}}
<div x-data="{ abierto: @js((bool) $avisoEspera) }" class="border-t border-gray-100 pt-4 space-y-3">
    <button type="button" x-on:click="abierto = ! abierto" x-bind:aria-expanded="abierto"
            class="inline-flex items-center gap-1 text-sm font-semibold text-marca-600 hover:text-marca-800">
        <x-icono nombre="clock" class="h-4 w-4" /> ¿El día que querés está completo? Anotate en la lista de espera
    </button>

    <div x-show="abierto" x-cloak class="space-y-3">
        <p class="text-sm text-gray-600">Si alguien cancela ese día, te llega un email. Le avisamos a todos los anotados y el primero que reserva se queda con el lugar.</p>

        @if ($avisoEspera)
            <p @class(['rounded-lg p-3 text-sm', 'bg-green-50 border border-green-200 text-green-800' => $anotadoEnEspera, 'bg-amber-50 border border-amber-200 text-amber-800' => ! $anotadoEnEspera]) role="status">{{ $avisoEspera }}</p>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="sm:flex-1">
                <x-input-label for="fechaEspera" value="Día que querés" />
                <input type="date" id="fechaEspera" wire:model="fechaEspera" min="{{ $esperaDesde }}" max="{{ $esperaHasta }}"
                       class="mt-1 block w-full border-gray-300 focus:border-marca-500 focus:ring-marca-500 rounded-md shadow-sm">
            </div>
            <button type="button" wire:click="anotarEnEspera" wire:loading.attr="disabled"
                    class="inline-flex justify-center px-4 py-2.5 rounded-lg border border-marca-600 bg-white font-semibold text-marca-700 hover:bg-marca-50 disabled:opacity-50">
                Avisarme si se libera
            </button>
        </div>
    </div>
</div>
