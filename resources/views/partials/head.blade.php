{{--
    <head> común a todas las páginas: meta para celulares, PWA (manifest, íconos,
    color de la barra) y assets compilados con Vite.
    Uso: @include('partials.head', ['titulo' => 'Opcional'])
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ isset($titulo) ? $titulo.' · ' : '' }}{{ \App\Models\Negocio::actual()->nombre }}</title>

{{-- PWA --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ config('turnero.pwa.theme_color') }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ \App\Models\Negocio::actual()->nombre }}">

@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
