<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email para comprobar que la cola y el correo funcionan (Sprint 4, HU2).
 * Se manda con: php artisan turnero:email-prueba tu@email.com
 */
class EmailDePrueba extends AvisoDelNegocio
{
    public function toMail(object $notifiable): MailMessage
    {
        return $this->mensaje($notifiable)
            ->subject('Email de prueba del sistema de turnos')
            ->line('Si estás leyendo esto, el envío de emails funciona: la cola y la tarea programada están bien configuradas.')
            ->line('Enviado el '.now()->format('d/m/Y \a \l\a\s H:i').'.');
    }
}
