# 0036. Lista de espera por servicio y día, con aviso por email

- **Estado:** Aceptada
- **Fecha:** 2026-12-13
- **Decidieron:** paola (PM/dev), Claude

## Contexto
Cuando un día está lleno, el cliente se va. Si después alguien cancela, el hueco queda vacío.

## Decisión
- Tabla `esperas` (cliente, servicio, día, profesional opcional; D8) y modelo `Espera`.
  Regla `lista_de_espera` en Reglas de reserva (se puede apagar).
- En la reserva, si el día no tiene horarios libres, aparece "Anotarme en la lista de espera".
  Máximo 5 anotaciones por cliente.
- `App\Services\ListaDeEspera`: al cancelarse o reprogramarse un turno se avisa por email
  (`LugarLiberado`) a **todos** los anotados de ese servicio y día; el primero que reserva se lo
  queda (D7). No se repite el aviso a la misma persona antes de 60 minutos. El email trae un link
  directo a la reserva con servicio, profesional y día.
- Al reservar ese día, el cliente sale solo de la lista. Cron `turnero:limpiar-esperas` (03:00)
  borra las de días pasados.
- Mis turnos muestra "En lista de espera" con Borrarme; la Agenda muestra quién espera ese día.

## Alternativas descartadas
- **Avisar de a uno, por orden, con tiempo para confirmar:** necesita reservas temporales y más
  crons; para un negocio chico alcanza con "el primero que reserva".

## Consecuencias
- Varios clientes pueden recibir el aviso y solo uno consigue el turno; el email lo dice.
