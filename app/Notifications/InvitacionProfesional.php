<?php

namespace App\Notifications;

use App\Models\Negocio;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

/**
 * Email que recibe un profesional cuando el admin lo da de alta,
 * con un enlace para crear su contraseña.
 *
 * El enlace es una URL firmada que vence a los 7 días. Al abrirlo se genera
 * un token de "restablecer contraseña" y se usa la misma pantalla del Sprint 1.
 *
 * Desde el Sprint 4 va por la cola como el resto de los emails (ver AvisoDelNegocio).
 */
class InvitacionProfesional extends AvisoDelNegocio
{
    public const DIAS_VALIDEZ = 7;

    /** Enlace firmado para aceptar la invitación. */
    public static function enlace(User $user): string
    {
        return URL::temporarySignedRoute('invitacion.aceptar', now()->addDays(self::DIAS_VALIDEZ), ['user' => $user->id]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $negocio = Negocio::actual()->nombre;

        return $this->mensaje($notifiable)
            ->subject("Te sumaron como profesional en {$negocio}")
            ->line("{$negocio} te dio de alta como profesional en su sistema de turnos.")
            ->line('Para ingresar, primero creá tu contraseña:')
            ->action('Crear mi contraseña', self::enlace($notifiable))
            ->line('El enlace vence en '.self::DIAS_VALIDEZ.' días. Si vence, pedile al negocio que te lo reenvíe.');
    }
}
