<?php

namespace App\Notifications;

use App\Models\Turno;
use Illuminate\Notifications\Messages\MailMessage;
use InvalidArgumentException;

/**
 * Email al admin y/o al profesional cuando pasa algo con un turno (Sprint 4, HU5).
 * A quién se manda lo decide la regla "Avisos por email al negocio" (ver Turno::avisarAlNegocio).
 *
 * "Responder a" es el email del cliente, así el negocio le contesta directo.
 */
class AvisoAlNegocio extends AvisoDelNegocio
{
    /** Entró un turno confirmado. */
    public const NUEVO = 'nuevo';

    /** Entró un pedido que hay que aprobar (confirmación manual). */
    public const PARA_APROBAR = 'para_aprobar';

    /** El cliente canceló su turno. */
    public const CANCELADO_POR_CLIENTE = 'cancelado_por_cliente';

    /** El cliente cambió el día u hora de su turno (Sprint 5, HU5). */
    public const REPROGRAMADO_POR_CLIENTE = 'reprogramado_por_cliente';

    public const TIPOS = [self::NUEVO, self::PARA_APROBAR, self::CANCELADO_POR_CLIENTE, self::REPROGRAMADO_POR_CLIENTE];

    public function __construct(public Turno $turno, public string $tipo)
    {
        if (! in_array($tipo, self::TIPOS, true)) {
            throw new InvalidArgumentException("Tipo de aviso desconocido: {$tipo}");
        }

        $this->afterCommit();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $turno = $this->turno->loadMissing('cliente', 'servicio', 'profesional.user');
        $cliente = $turno->cliente;
        $cuando = $turno->cuandoTexto();

        [$asunto, $intro, $boton] = match ($this->tipo) {
            self::NUEVO => ["Nuevo turno: {$cuando}", "{$cliente->name} reservó un turno.", 'Ver en la Agenda'],
            // Solo el admin aprueba; el profesional se entera de que hay un pedido en espera.
            self::PARA_APROBAR => $notifiable->isAdmin()
                ? ["Turno para aprobar: {$cuando}", "{$cliente->name} pidió un turno. Aprobalo o rechazalo desde la Agenda.", 'Aprobar o rechazar']
                : ["Turno para aprobar: {$cuando}", "{$cliente->name} pidió un turno con vos. El administrador lo tiene que aprobar.", 'Ver en la Agenda'],
            self::REPROGRAMADO_POR_CLIENTE => ["Turno cambiado por el cliente: ahora es el {$cuando}", "{$cliente->name} cambió el día u hora de su turno.", 'Ver en la Agenda'],
            self::CANCELADO_POR_CLIENTE => ["Turno cancelado por el cliente: {$cuando}", "{$cliente->name} canceló su turno. El horario quedó libre.", 'Ver en la Agenda'],
        };

        $mensaje = $this->mensaje($notifiable)->subject($asunto)->line($intro)
            ->line('**Servicio:** '.$turno->servicio->nombre)
            ->line('**Con:** '.$turno->profesional->nombre())
            ->line('**Cuándo:** '.$cuando);
        if ($turno->cuandoAnteriorTexto() && $turno->reprogramado_por === Turno::CANCELADO_POR_CLIENTE) {
            $mensaje->line('**Antes era:** '.$turno->cuandoAnteriorTexto());
        }
        if ($turno->senaPagada()) {
            $mensaje->line('**Seña pagada con Mercado Pago:** '.$turno->senaTexto()); // Sprint 8, HU4
        }
        $mensaje->line('**Cliente:** '.$cliente->name.' · '.($cliente->telefono ?: $cliente->email));

        // Las respuestas van al cliente, no al negocio (que es quien recibe este email).
        $mensaje->replyTo = [[$cliente->email, $cliente->name]];

        return $mensaje->action($boton, route('agenda', ['dia' => $turno->inicio->toDateString()]));
    }
}
