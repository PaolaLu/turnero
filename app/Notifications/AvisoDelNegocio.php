<?php

namespace App\Notifications;

use App\Models\Negocio;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

/**
 * Base de todos los emails que manda el turnero en nombre del negocio (Sprint 4, HU2).
 *
 * - Van a la cola (ShouldQueue, driver "database"): la pantalla responde al instante y el
 *   email sale cuando corre la tarea programada (ver routes/console.php). Así, si el SMTP
 *   tarda o falla, la reserva no se ve afectada.
 * - Si el envío falla se reintenta 3 veces (a 1 y 5 minutos); después queda en "failed_jobs".
 * - Remitente: la dirección de MAIL_FROM_ADDRESS con el nombre del negocio, y
 *   "responder a" el email del negocio (si está cargado), así las respuestas le llegan a él.
 *
 * Cada email concreto extiende esta clase y arma su contenido con mensaje().
 */
abstract class AvisoDelNegocio extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels; // SerializesModels: en la cola se guarda solo el id del turno y se recarga al enviar

    /** Intentos de envío antes de darlo por fallido. */
    public int $tries = 3;

    /** Segundos de espera entre intentos. */
    public array $backoff = [60, 300];

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    abstract public function toMail(object $notifiable): MailMessage;

    /**
     * Mensaje base con remitente, saludo y despedida del negocio.
     * Para destinatarios sin cuenta (ej: email de prueba) el saludo va sin nombre.
     */
    protected function mensaje(object $notifiable): MailMessage
    {
        $negocio = Negocio::actual();
        $nombre = $notifiable->name ?? null;

        $mensaje = (new MailMessage)
            ->from(config('mail.from.address'), $negocio->nombre)
            ->greeting($nombre ? "¡Hola, {$nombre}!" : '¡Hola!')
            ->salutation('Saludos, '.$negocio->nombre);

        if ($negocio->email) {
            $mensaje->replyTo($negocio->email, $negocio->nombre);
        }

        return $mensaje;
    }
}
