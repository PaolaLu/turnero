<?php

use App\Http\Controllers\Admin\CompartirController;
use App\Http\Controllers\Admin\EstadoDelSistemaController;
use App\Http\Controllers\AvisoMercadoPagoController;
use App\Http\Controllers\InstaladorController;
use App\Http\Controllers\InvitacionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\SenaController;
use App\Models\Profesional;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('inicio');

// Instalador web (Sprint 6, HU2): solo mientras el sistema no está instalado.
Route::get('/instalar', [InstaladorController::class, 'show'])->name('instalar');
Route::post('/instalar', [InstaladorController::class, 'store'])->middleware('throttle:10,1')->name('instalar.guardar');

// Avisos de pago de Mercado Pago (webhook, Sprint 8 HU5). Público: Mercado Pago no inicia sesión.
Route::post('/mercadopago/avisos', AvisoMercadoPagoController::class)->middleware('throttle:120,1')->name('mercadopago.avisos');

// Manifest de la PWA (app instalable en celular y compu)
Route::get('/manifest.webmanifest', PwaManifestController::class)->name('pwa.manifest');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Enlace del email de invitación a un profesional (URL firmada, vence a los 7 días)
Route::get('/invitacion/{user}', InvitacionController::class)->name('invitacion.aceptar');

// Reserva de turnos: solo clientes con email verificado (Sprint 3, HU3).
// Un visitante va al login y, al ingresar o registrarse, vuelve acá.
Route::middleware(['auth', 'verified', 'role:cliente'])->group(function () {
    Route::view('/reservar', 'cliente.reservar')->name('reservar');
    Route::view('/mis-turnos', 'cliente.mis-turnos')->name('mis-turnos');
    // Seña con Mercado Pago (Sprint 8, HU4)
    Route::get('/turnos/{turno}/pagar-sena', [SenaController::class, 'pagar'])->middleware('throttle:20,1')->name('sena.pagar');
    Route::get('/turnos/{turno}/sena', [SenaController::class, 'volver'])->name('sena.volver');
    Route::get('/turnos/{turno}/sena-simulada', [SenaController::class, 'simulador'])->name('sena.simulador');
    Route::post('/turnos/{turno}/sena-simulada', [SenaController::class, 'simularPago'])->name('sena.simular');
});

// Agenda de turnos (Sprint 3, HU5): el admin ve todos, el profesional solo los suyos.
Route::middleware(['auth', 'verified', 'role:admin,profesional'])->group(function () {
    Route::view('/agenda', 'agenda.index')->name('agenda');
    // Ausencias del profesional (Sprint 5, HU2): el admin las de todos, el profesional las suyas.
    Route::view('/ausencias', 'ausencias.index')->name('ausencias');
});

// Panel del administrador del negocio
Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/negocio', 'admin.negocio')->name('negocio');
    Route::view('/servicios', 'admin.servicios')->name('servicios');
    Route::view('/profesionales', 'admin.profesionales')->name('profesionales');
    Route::view('/feriados-y-cierres', 'admin.feriados-y-cierres')->name('feriados');
    Route::get('/profesionales/{profesional}/horario', fn (Profesional $profesional) => view('admin.horario-profesional', compact('profesional')))
        ->name('profesionales.horario');
    // Estado del sistema (Sprint 6, HU1): revisión de la instalación y email de prueba.
    Route::get('/estado', [EstadoDelSistemaController::class, 'show'])->name('estado');
    Route::post('/estado/email-de-prueba', [EstadoDelSistemaController::class, 'emailDePrueba'])
        ->middleware('throttle:3,1')->name('estado.email-prueba');
    Route::post('/estado/actualizar', [EstadoDelSistemaController::class, 'actualizar'])->name('estado.actualizar');
    // Compartir mi negocio (Sprint 7, HU4): link, código QR y cartel para imprimir.
    Route::get('/compartir', [CompartirController::class, 'show'])->name('compartir');
    Route::get('/compartir/qr.{formato}', [CompartirController::class, 'descargar'])->name('compartir.qr');
    Route::get('/compartir/cartel', [CompartirController::class, 'cartel'])->name('compartir.cartel');
    // Cobro de señas con Mercado Pago (Sprint 8, HU3).
    Route::view('/senas', 'admin.cobro-de-senas')->name('senas');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
