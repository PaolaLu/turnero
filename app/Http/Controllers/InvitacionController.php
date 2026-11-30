<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

/**
 * Enlace del email de invitación a un profesional.
 *
 * Si la firma es válida: marca el email como verificado (la persona demostró que
 * es suya) y la manda a la pantalla de crear contraseña con un token nuevo.
 */
class InvitacionController extends Controller
{
    public function __invoke(Request $request, User $user)
    {
        // Enlace vencido o modificado: mensaje claro en vez de un 403 genérico.
        if (! $request->hasValidSignature()) {
            return response()->view('invitacion.vencida', status: 403);
        }

        abort_unless($user->isProfesional() && $user->puedeIngresar(), 403);

        // Si había alguien con la sesión abierta en este navegador, la cerramos.
        if (Auth::check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $token = Password::broker()->createToken($user);

        return redirect()->route('password.reset', ['token' => $token, 'email' => $user->email]);
    }
}
