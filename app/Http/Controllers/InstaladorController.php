<?php

namespace App\Http\Controllers;

use App\Services\EstadoDelSistema;
use App\Services\Instalador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;

/**
 * Instalador web (Sprint 6, HU2): /instalar.
 *
 * Solo existe mientras el sistema no está instalado; después responde 404.
 */
class InstaladorController extends Controller
{
    public function show(Request $request, EstadoDelSistema $estado): View
    {
        abort_if(Instalador::estaInstalado(), 404);

        $requisitos = $estado->requisitosDeInstalacion();

        return view('instalador.index', [
            'requisitos' => $requisitos,
            'requisitosOk' => collect($requisitos)->doesntContain('estado', EstadoDelSistema::ERROR),
            'urlSugerida' => $request->getSchemeAndHttpHost(),
        ]);
    }

    public function store(Request $request, Instalador $instalador): RedirectResponse
    {
        abort_if(Instalador::estaInstalado(), 404);

        $datos = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'puerto' => ['required', 'integer', 'between:1,65535'],
            'base' => ['required', 'string', 'max:64'],
            'usuario' => ['required', 'string', 'max:64'],
            'clave' => ['nullable', 'string', 'max:255'],
            'negocio' => ['required', 'string', 'max:100'],
            'url' => ['required', 'url:http,https', 'max:255'],
            'admin_nombre' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_clave' => ['required', 'confirmed', Password::defaults()],
        ], [], [
            'host' => 'servidor de la base',
            'puerto' => 'puerto',
            'base' => 'nombre de la base',
            'usuario' => 'usuario de la base',
            'clave' => 'contraseña de la base',
            'negocio' => 'nombre del negocio',
            'url' => 'dirección del sitio',
            'admin_nombre' => 'tu nombre',
            'admin_email' => 'tu email',
            'admin_clave' => 'tu contraseña',
        ]);

        try {
            $admin = $instalador->instalar($datos);
        } catch (RuntimeException $e) {
            return back()->withInput($request->except('clave', 'admin_clave', 'admin_clave_confirmation'))
                ->withErrors(['instalacion' => $e->getMessage()]);
        }

        // La sesión del instalador era provisoria (en archivos): se entra de nuevo con la cuenta recién creada.
        Auth::logout();

        return redirect()->route('login', ['instalado' => 1, 'email' => $admin->email]);
    }
}
