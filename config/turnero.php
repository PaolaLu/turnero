<?php

/*
| Configuración propia del Turnero.
| Los valores salen del .env para que cada instalación (cada negocio) tenga los suyos.
*/

return [

    // Sprint 6, HU2: el instalador web (/instalar) lo pone en true al terminar.
    // Mientras sea false (y no haya un admin en la base), todas las páginas llevan a /instalar.
    'instalado' => (bool) env('TURNERO_INSTALADO', false),

    // Datos del primer administrador, usados por AdminSeeder al instalar.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrador'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Sprint 8, HU4: Mercado Pago simulado, para probar las señas sin cuenta ni plata real.
    // Con TURNERO_MP_SIMULADO=true, "Cobro de señas" acepta el Access Token "SIMULADO" y el pago
    // se hace en una pantalla de prueba del propio turnero. NUNCA funciona en producción.
    'mp_simulado' => (bool) env('TURNERO_MP_SIMULADO', false) && env('APP_ENV') !== 'production',

    // Aplicación instalable (PWA). El nombre sale de APP_NAME; en el paso 5
    // se reemplaza por el nombre del negocio cargado por el admin.
    'pwa' => [
        // El color de la barra del navegador sale del color de marca del negocio (Sprint 7, HU1).
        'background_color' => '#f3f4f6', // gray-100 (pantalla de carga al abrir la app)
    ],

];
