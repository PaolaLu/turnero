{{-- Plantilla de todos los emails (Sprint 4, HU2): encabezado con logo y nombre del negocio, pie con sus datos de contacto. --}}
@php
    $negocio = \App\Models\Negocio::actual();
    $contacto = array_filter([$negocio->direccion, $negocio->telefono, $negocio->email]);
@endphp
<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
@if ($negocio->logoUrl())
<img src="{{ url($negocio->logoUrl()) }}" class="logo" alt="" style="height: 64px; width: auto; max-height: 64px;"><br>
@endif
{{ $negocio->nombre }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
**{{ $negocio->nombre }}**@if ($contacto)<br>{{ implode(' · ', $contacto) }}@endif
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
