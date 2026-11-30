{{--
    Logo de la app: si el negocio cargó su logo en "Mi negocio", se muestra ese;
    si no, el ícono genérico de calendario. Con :generico="true" siempre usa el genérico.
--}}
@props(['generico' => false])

@php($logoUrl = $generico ? null : \App\Models\Negocio::actual()->logoUrl())

@if ($logoUrl)
    <img src="{{ $logoUrl }}" alt="{{ \App\Models\Negocio::actual()->nombre }}" {{ $attributes->merge(['class' => 'object-contain']) }}>
@else
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" {{ $attributes }}>
        <rect x="3" y="4.5" width="18" height="16" rx="2.5" />
        <path d="M3 9.5h18M8 2.5v4M16 2.5v4" />
        <path d="m8.5 15 2.5 2.5 4.5-5" />
    </svg>
@endif
