<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\EmailDePrueba;
use App\Services\EstadoDelSistema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantalla "Estado del sistema" del admin (Sprint 6, HU1).
 *
 * Muestra los mismos chequeos que "php artisan turnero:estado", para verificar una
 * instalación en Hostinger desde el navegador (sin SSH), y permite mandarse un email
 * de prueba para comprobar la casilla y el cron.
 */
class EstadoDelSistemaController extends Controller
{
    public function show(EstadoDelSistema $estado): View
    {
        return view('admin.estado', [
            'chequeos' => $estado->chequeos(),
            'todoBien' => $estado->todoBien(),
        ]);
    }

    public function emailDePrueba(Request $request): RedirectResponse
    {
        $request->user()->notify(new EmailDePrueba);

        return redirect()->route('admin.estado')->with('status', 'email-prueba-en-cola');
    }
}
