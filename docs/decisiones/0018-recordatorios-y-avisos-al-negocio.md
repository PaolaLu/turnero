# 0018. Emails al cliente, recordatorio y avisos al negocio

- **Estado:** Aceptada
- **Fecha:** 2026-12-02
- **Decidieron:** paola (PM/dev), Claude

## Contexto
El cliente no se enteraba si el negocio aprobaba, rechazaba o cancelaba su turno, y el negocio no
se enteraba de turnos nuevos o cancelaciones sin entrar a la Agenda. paola pidió que cada regla sea
configurable con opciones, con la recomendada por defecto.

## Decisión
- **Al cliente** (`TurnoActualizado`, un email con variantes): reservado, pendiente de aprobación,
  aprobado, rechazado, cancelado por el negocio, cancelado por él (comprobante) y recordatorio.
  Trae servicio, profesional, cuándo, precio y dirección; si todavía puede cancelar desde la web se
  lo dice, si no le da el teléfono del negocio.
- Los emails se disparan desde el **dominio**, no desde las pantallas: `ReservaDeTurnos::reservar()`
  (después de la transacción) y `Turno::aprobar()` / `Turno::cancelar()`. Un pendiente cancelado
  por el negocio es un "rechazo".
- **Recordatorio:** regla `horas_recordatorio` (No mandar, 2, 12, **24**, 48 horas antes). El comando
  `turnero:recordatorios` corre cada 15 minutos, toma los turnos **confirmados** dentro de la
  ventana y marca `turnos.recordatorio_enviado_at` antes de encolar: sale **uno solo** por turno.
  No se recuerda un turno reservado cuando ya faltaba menos que el plazo.
- **Al negocio** (`AvisoAlNegocio`): turno nuevo, turno para aprobar y cancelado por el cliente.
  Regla `avisos_negocio`: **al profesional del turno y al admin**, solo profesional, solo admin o a
  nadie. Sin repetir si el admin también atiende; nunca a usuarios que no pueden ingresar. Botón a
  la Agenda de ese día y "responder a" el cliente.

## Alternativas descartadas
- **Una clase de email por caso:** 10 clases casi iguales; las variantes comparten formato.
- **Disparar los emails desde los componentes Livewire:** se olvidarían en pantallas futuras
  (por ejemplo, si el admin carga turnos a nombre de un cliente).
- **Recordatorio por WhatsApp o SMS:** requieren servicios pagos.

## Consecuencias
- Cualquier código nuevo que cambie el estado de un turno tiene que usar `aprobar()` / `cancelar()`
  para que salgan los emails.
- El recordatorio puede llegar hasta 15 minutos después del momento exacto (frecuencia de la tarea).
- Si se cambia la regla de recordatorio, aplica a las próximas pasadas; no se reenvían los ya mandados.
