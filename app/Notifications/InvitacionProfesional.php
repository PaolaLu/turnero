<?php

namespace App\Notifications;

use App\Models\Negocio;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Email que recibe un profesional cuando el admin lo da de alta,
 * con un enlace para crear su contraseña.
 *
 * El enlace es una URL firmada que vence a los 7 días. Al abrirlo se genera
 * un token de "restablecer contraseña" y se usa la misma pantalla del Sprint 1.
 */
class InvitacionProfesional extends Notification
{
    public const DIAS_VALIDEZ = 7;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** Enlace firmado para aceptar la invitación. */
    public static function enlace(User $user): string
    {
        return URL::temporarySignedRoute('invitacion.aceptar', now()->addDays(self::DIAS_VALIDEZ), ['user' => $user->id]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $negocio = Negocio::actual()->nombre;

        return (new MailMessage)
            ->subject("Te sumaron como profesional en {$negocio}")
            ->greeting("¡Hola, {$notifiable->name}!")
            ->line("{$negocio} te dio de alta como profesional en su sistema de turnos.")
            ->line('Para ingresar, primero creá tu contraseña:')
            ->action('Crear mi contraseña', self::enlace($notifiable))
            ->line('El enlace vence en '.self::DIAS_VALIDEZ.' días. Si vence, pedile al negocio que te lo reenvíe.')
            ->salutation('Saludos, '.$negocio);
    }
}
