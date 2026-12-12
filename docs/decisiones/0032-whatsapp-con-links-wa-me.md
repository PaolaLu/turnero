# 0032. WhatsApp con links wa.me y mensajes listos

- **Estado:** Aceptada
- **Fecha:** 2026-12-11
- **Decidieron:** paola (PM/dev), Claude

## Contexto
En Argentina los clientes y los negocios se comunican por WhatsApp. La API oficial de WhatsApp es
paga y compleja (paola la descartó el 2026-12-10). Se necesita algo gratis.

## Decisión
- **Links `https://wa.me/NUMERO?text=...`**: abren WhatsApp con el chat y el texto escrito; la
  persona revisa y toca Enviar. Gratis, sin API ni cuenta especial. Todo en `App\Support\WhatsApp`.
- **Número** (D6): campo aparte `negocio.whatsapp` en Mi negocio, con las mismas reglas que el
  teléfono del cliente. Sin "+" se asume un celular argentino con código de área, sin 0 ni 15
  (se antepone 549); con "+" se respeta. Botón "Probar" que abre el chat con el número escrito.
- **Vidriera:** botón flotante y línea en Contacto con "Hola {negocio}! Quiero consultar por un
  turno." Si no hay WhatsApp cargado, no aparece.
- **Agenda** (D7): menú por turno con 3 textos fijos (confirmación, recordatorio y cambio de horario,
  este último solo si el turno se reprogramó) y "Solo abrir el chat". Para admin y profesional;
  solo si el cliente tiene teléfono. Un turno cancelado solo ofrece abrir el chat.
- `User::whatsappUrl()` usa la misma lógica.

## Alternativas descartadas
- **API oficial de WhatsApp Business:** paga, pide verificación de Meta y un servidor que reciba
  avisos.
- **Textos editables por el admin:** más pantalla; se puede sumar después.
- **Usar el teléfono del negocio con una casilla "es WhatsApp":** muchos negocios tienen fijo y celular.

## Consecuencias
- Los mensajes no se mandan solos: siempre los envía una persona (no sirve para avisos automáticos).
- Los números de otros países tienen que cargarse con "+" y el código.
