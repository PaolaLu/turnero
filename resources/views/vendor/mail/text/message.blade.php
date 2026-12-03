{{-- Versión de texto plano de la plantilla (Sprint 4, HU2). --}}
@php
    $negocio = \App\Models\Negocio::actual();
    $contacto = array_filter([$negocio->direccion, $negocio->telefono, $negocio->email]);
@endphp
<x-mail::layout>
    {{-- Header --}}
    <x-slot:header>
        {{ $negocio->nombre }}
    </x-slot:header>

    {{-- Body --}}
    {{ $slot }}

    {{-- Subcopy --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {{ $subcopy }}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Footer --}}
    <x-slot:footer>
        <x-mail::footer>
            {{ $negocio->nombre }}@if ($contacto) · {{ implode(' · ', $contacto) }}@endif
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>
