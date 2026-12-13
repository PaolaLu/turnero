<?php

namespace App\Notifications;

use App\Models\Negocio;
use App\Models\Turno;
use Illuminate\Notifications\Messages\MailMessage;
use InvalidArgumentException;

/**
 * Email al cliente cada vez que cambia su turno (Sprint 4, HU3).
 *
 * Un solo email con variantes según qué pasó, para que todos tengan el mismo formato:
 * asunto con fecha y hora, el detalle del turno y un botón a "Mis turnos" o "Reservar turno".
 */
class TurnoActualizado extends AvisoDelNegocio
{
    /** Reservó y quedó confirmado al instante. */
    public const RESERVADO = 'reservado';

    /** Reservó y el negocio lo tiene que aprobar (confirmación manual). */
    public const PENDIENTE = 'pendiente';

    /** El admin aprobó un turno pendiente. */
    public const APROBADO = 'aprobado';

    /** El admin rechazó un turno pendiente. */
    public const RECHAZADO = 'rechazado';

    /** El negocio canceló un turno confirmado. */
    public const CANCELADO_POR_NEGOCIO = 'cancelado_por_negocio';

    /** El cliente canceló su turno (sirve de comprobante). */
    public const CANCELADO_POR_CLIENTE = 'cancelado_por_cliente';

    /** Recordatorio automático antes del turno (Sprint 4, HU4). */
    public const RECORDATORIO = 'recordatorio';

    /** Se cambió el día, la hora o el profesional del turno (Sprint 5, HU4). */
    public const REPROGRAMADO = 'reprogramado';

    /** No pagó la seña a tiempo y el turno se canceló solo (Sprint 8, HU4). */
    public const SENA_VENCIDA = 'sena_vencida';

    /** El negocio le devolvió la seña (Sprint 8, HU5; desde el Sprint 9 la devolución se hace a mano). */
    public const SENA_DEVUELTA = 'sena_devuelta';

    public const TIPOS = [
        self::REPROGRAMADO, self::RECORDATORIO, self::RESERVADO, self::PENDIENTE, self::APROBADO,
        self::RECHAZADO, self::CANCELADO_POR_NEGOCIO, self::CANCELADO_POR_CLIENTE, self::SENA_VENCIDA, self::SENA_DEVUELTA,
    ];

    public function __construct(public Turno $turno, public string $tipo)
    {
        if (! in_array($tipo, self::TIPOS, true)) {
            throw new InvalidArgumentException("Tipo de aviso desconocido: {$tipo}");
        }

        // Si se dispara dentro de una transacción, se encola recién cuando se confirma.
        $this->afterCommit();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $turno = $this->turno->loadMissing('servicio', 'profesional.user');
        $negocio = Negocio::actual();
        $cuando = $turno->cuandoTexto();

        [$asunto, $intro] = match ($this->tipo) {
            self::REPROGRAMADO => $turno->reprogramado_por === Turno::CANCELADO_POR_CLIENTE
                ? ["Cambiaste tu turno: ahora es el {$cuando}", $turno->estaPendiente()
                    ? 'Recibimos el cambio de tu turno. El negocio lo tiene que confirmar y te vamos a avisar por email.'
                    : 'Cambiaste tu turno. Te esperamos en el horario nuevo.']
                : ["Tu turno cambió: ahora es el {$cuando}", 'El negocio cambió tu turno. Disculpá las molestias. Si el nuevo horario no te sirve, avisanos.'],
            self::RECORDATORIO => ["Recordatorio de tu turno: {$cuando}", 'Te recordamos que tenés un turno. ¡Te esperamos!'],
            self::RESERVADO => ["Turno confirmado: {$cuando}", 'Tu turno quedó reservado. Te esperamos.'],
            self::PENDIENTE => ["Recibimos tu pedido de turno: {$cuando}", 'Recibimos tu pedido. El negocio lo tiene que confirmar y te vamos a avisar por email.'],
            self::APROBADO => ["Turno confirmado: {$cuando}", '¡Buenas noticias! El negocio confirmó tu turno. Te esperamos.'],
            self::RECHAZADO => ["No pudimos darte el turno del {$cuando}", 'Lo sentimos: el negocio no puede atenderte en ese horario. Podés pedir otro.'],
            self::CANCELADO_POR_NEGOCIO => ["Turno cancelado: {$cuando}", 'El negocio tuvo que cancelar tu turno. Disculpá las molestias. Podés reservar otro.'],
            self::CANCELADO_POR_CLIENTE => ["Cancelaste tu turno: {$cuando}", 'Cancelaste tu turno. El horario quedó libre. Si querés, podés reservar otro.'],
            self::SENA_DEVUELTA => ["Te devolvimos la seña del turno del {$cuando}", 'Te devolvimos la seña de '.$turno->senaTexto().'. Si no la ves en tu cuenta, comunicate con el negocio.'],
            self::SENA_VENCIDA => ["Se venció el tiempo para pagar la seña: {$cuando}", 'No recibimos el pago de la seña a tiempo, así que el horario quedó libre. Si todavía lo querés, podés reservar de nuevo.'],
        };

        $mensaje = $this->mensaje($notifiable)->subject($asunto)->line($intro);

        // Detalle del turno.
        $mensaje->line('**Servicio:** '.$turno->servicio->nombre)
            ->line('**Con:** '.$turno->profesional->nombre())
            ->line('**Cuándo:** '.$cuando);
        if ($this->tipo === self::REPROGRAMADO && $turno->cuandoAnteriorTexto()) {
            $mensaje->line('**Antes era:** '.$turno->cuandoAnteriorTexto().' (ese horario ya no vale)');
        }
        // Sprint 8, HU5: qué pasa con la seña cuando se cancela.
        if (in_array($this->tipo, [self::CANCELADO_POR_CLIENTE, self::CANCELADO_POR_NEGOCIO, self::RECHAZADO], true) && $turno->senaPagada() && ! $turno->senaDevuelta()) {
            $mensaje->line($turno->senaADevolver($negocio)
                ? 'Te vamos a devolver la seña de '.$turno->senaTexto().'. El negocio se va a comunicar con vos para hacerlo.'
                : 'La seña de '.$turno->senaTexto().' no se devuelve, según las reglas del negocio.');
        }

        if ($turno->senaPagada() && $this->sigueActivo()) {
            // Sprint 8, HU4
            $mensaje->line('**Precio:** '.$turno->precioTexto().' (pagaste '.$turno->senaTexto().' de seña; en el local abonás '.$turno->restoTexto().')');
        } elseif ($turno->precioTexto()) {
            $mensaje->line('**Precio:** '.$turno->precioTexto().' (se abona en el local)');
        }
        if ($negocio->direccion) {
            $mensaje->line('**Dónde:** '.$negocio->direccion);
        }

        if ($this->sigueActivo()) {
            // Qué hacer si no puede venir: cancelar desde la web (si todavía está en plazo) o avisar por teléfono.
            if ($turno->clientePuedeCancelar($negocio)) {
                $horas = $negocio->horas_para_cancelar;
                $mensaje->line("Si no podés venir, cancelalo desde \"Mis turnos\" hasta {$horas} ".($horas === 1 ? 'hora' : 'horas').' antes.');
            } elseif ($negocio->telefono) {
                $mensaje->line("Si no podés venir, avisale al negocio al {$negocio->telefono}.");
            }

            return $mensaje->action('Ver mis turnos', route('mis-turnos'));
        }

        return $mensaje->action('Reservar otro turno', route('reservar'));
    }

    /** ¿El turno sigue en pie después de este aviso? (si no, se ofrece reservar otro) */
    private function sigueActivo(): bool
    {
        return in_array($this->tipo, [self::REPROGRAMADO, self::RECORDATORIO, self::RESERVADO, self::PENDIENTE, self::APROBADO], true);
    }
}
