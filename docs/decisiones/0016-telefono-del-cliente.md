# 0016. Teléfono del cliente y contacto rápido desde la Agenda

- **Estado:** Aceptada
- **Fecha:** 2026-12-02
- **Decidieron:** paola (PM/dev), Claude

## Contexto
La Agenda solo mostraba el email del cliente. El negocio necesita llamarlo o escribirle por
WhatsApp si hay un cambio. Ya había clientes registrados sin teléfono.

## Decisión
- Columna `users.telefono` (texto, hasta 20 caracteres, **nullable** por los clientes viejos).
- **Obligatorio** al registrarse y para el cliente en "Perfil"; **opcional** para admin y profesional.
  Validación única en `User::reglasTelefono()`: números, espacios, guiones y un `+` inicial, de 8 a
  20 caracteres, con un solo mensaje de error claro.
- Un cliente sin teléfono lo carga **una sola vez** en el paso 5 de "Reservar turno"; queda en su cuenta.
- La Agenda muestra el teléfono con enlaces **Llamar** (`tel:`), **WhatsApp** (`https://wa.me/…`) y
  **Email**. Sin teléfono, se ve el email como antes.
- WhatsApp: si el número no empieza con `+`, se asume celular argentino y se antepone `549`
  (`User::PREFIJO_WHATSAPP`), quitando un 0 inicial. Se pide cargarlo "con código de área, sin 0 ni 15".

## Alternativas descartadas
- **Teléfono opcional:** la agenda quedaría a medias; paola eligió obligatorio (D3 del plan).
- **API de WhatsApp Business:** es paga y requiere cuenta verificada; `wa.me` es un enlace gratis.
- **Paquete de validación de teléfonos (libphonenumber):** agrega una dependencia grande para un
  caso simple.

## Consecuencias
- Para vender fuera de Argentina hay que cambiar `PREFIJO_WHATSAPP` (o hacerlo configurable).
- Un número mal cargado (por ejemplo con 15) arma un enlace de WhatsApp que no abre el chat;
  "Llamar" igual funciona.
