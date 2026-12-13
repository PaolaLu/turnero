<?php

namespace App\Notifications;

use App\Models\Espera;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email "Se liberó un lugar" a quien está en la lista de espera (Sprint 8, HU2, decisión D7).
 *
 * Se manda a todos los anotados que entran en el hueco; el primero que reserva se queda con el lugar.
 * El botón lleva a "Reservar turno" con el servicio, el profesional y el día ya elegidos.
 */
class LugarLiberado extends AvisoDelNegocio
{
    public function __construct(public Espera $espera)
    {
        $this->afterCommit();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $espera = $this->espera->loadMissing('servicio', 'profesional.user');
        $dia = $espera->diaTexto();

        return $this->mensaje($notifiable)
            ->subject("Se liberó un lugar el {$dia}")
            ->line("Estabas en la lista de espera y se liberó un lugar para **{$espera->servicio->nombre}** el **{$dia}** con {$espera->conQuienTexto()}.")
            ->line('Le avisamos a todas las personas anotadas: el primero que reserva se queda con el lugar.')
            ->action('Reservar ahora', route('reservar', array_filter([
                'servicio' => $espera->servicio_id,
                'profesional' => $espera->profesional_id,
                'dia' => $espera->fecha->toDateString(),
            ])))
            ->line('Si ya no te interesa, podés borrarte de la lista desde "Mis turnos".');
    }
}
