{{--
    Caja con un link y botón "Copiar" (Sprint 7, HU4).
    Usa el portapapeles del navegador; si no se puede (por ejemplo sin https), selecciona
    el texto para que la persona lo copie a mano.

    Uso: <x-boton-copiar :texto="$link" id="link-negocio" />
--}}
@props(['texto', 'id'])

<div x-data="{ copiado: false }" class="flex gap-2">
    <input id="{{ $id }}" type="text" readonly value="{{ $texto }}" x-ref="campo" x-on:focus="$el.select()"
           class="min-w-0 flex-1 rounded-md border-gray-300 bg-gray-50 text-sm text-gray-800 shadow-sm focus:border-marca-500 focus:ring-marca-500">
    <button type="button"
            x-on:click="
                navigator.clipboard?.writeText($refs.campo.value)
                    .then(() => { copiado = true; setTimeout(() => copiado = false, 2000) })
                    .catch(() => $refs.campo.select())
                    ?? $refs.campo.select()
            "
            class="inline-flex shrink-0 items-center gap-1 rounded-md bg-marca-600 px-3 py-2 text-sm font-semibold text-white hover:bg-marca-700 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
        <x-icono nombre="link" class="h-4 w-4" />
        <span x-text="copiado ? '¡Copiado!' : 'Copiar'">Copiar</span>
    </button>
</div>
