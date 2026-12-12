# Sprint 7: imagen y difusión

- **Fechas:** 2026-12-10 al 2026-12-12
- **Objetivo:** que el turnero se vea como la marca de cada negocio y sea fácil de difundir:
  colores y portada, vidriera con botón Reservar, WhatsApp con mensaje listo, link + código QR
  y agenda con una columna por profesional.
- **Origen:** lista priorizada a partir de 4 turneros de la competencia (2026-12-10). paola descartó
  lo de costo o complejidad (asistente IA, API oficial de WhatsApp, factura electrónica, historia
  clínica). Este sprint toma los puntos 1, 2, 4 y 5; el Sprint 8 tomará 3 (señas con Mercado Pago),
  6 (lista de espera) y 7 (estados completado / no vino).
- **Épicas:** 1 (configuración del negocio), 3 (reserva pública), 4 (panel admin) y la nueva
  **7 (imagen y difusión)**.
- **Rama:** `claude/project-thread-v7bqdr`, que sale de la rama del Sprint 6
  (`claude/project-thread-g2apa0`) porque usa el logo en `uploads` de su paso 1.
- **Relación con el Sprint 6:** quedó en pausa después del paso 2 (D0). Se retoma en el paso 3
  (zip, deploy, demo y fotos para Mercado Libre) ya con la imagen nueva.
- **Plan:** Claude Doc "Plan Sprint 7: imagen y difusión". paola dio el OK con las decisiones
  recomendadas D0 a D9.

## Historias

| HU | Historia | Estado |
| --- | --- | --- |
| HU1 | Como admin, quiero elegir el color de mi negocio y subir una portada para que el turnero se vea como mi marca | Terminada |
| HU2 | Como cliente, quiero una página de inicio linda con un botón Reservar y tarjetas de servicios | Terminada |
| HU3 | Como cliente, quiero escribirle al negocio por WhatsApp; como admin, avisarle a un cliente desde la Agenda | Terminada |
| HU4 | Como admin, quiero copiar mi link y bajar un código QR y un cartel para imprimir | Terminada |
| HU5 | Como admin, quiero ver la agenda del día con una columna por profesional | Terminada |
| HU6 | Como equipo, queremos las decisiones documentadas y el sprint cerrado con un PR | Terminada |

### Criterios de aceptación cumplidos

- **HU1:** 8 colores con vista previa, aplicados en todo el sitio sin recompilar y con contraste AA;
  portada en `uploads` (hasta 2 MB) que se puede quitar; íconos Heroicons copiados; estados con el
  mismo color e ícono en todo el sistema; Inicio del panel con accesos
  ([0030](../decisiones/0030-imagen-del-negocio.md)).
- **HU2:** portada con botón Reservar, horario de hoy y dirección; tarjetas con link directo a la
  reserva (también después del login); profesionales con sus servicios; "Cómo llegar"; Open Graph
  ([0031](../decisiones/0031-vidriera-con-links-directos.md)).
- **HU3:** campo WhatsApp con ayuda y Probar; botón flotante en la vidriera; menú con 3 mensajes
  listos por turno en la Agenda ([0032](../decisiones/0032-whatsapp-con-links-wa-me.md)).
- **HU4:** pantalla Compartir mi negocio con Copiar, QR en PNG y SVG, cartel A4 y links por servicio
  ([0033](../decisiones/0033-codigo-qr-en-el-servidor.md)).
- **HU5:** vista Columnas con bloques por estado, grises para fuera de horario, cierres y ausencias,
  selector Lista / Columnas y tarjeta del turno elegido
  ([0034](../decisiones/0034-agenda-en-columnas.md)).
- **HU6:** decisiones 0030 a 0034, este resumen y el PR.

## Pasos y verificación

| Paso | Commit | Verificado por paola |
| --- | --- | --- |
| 1 (HU1) | `9974070` | 2026-12-11 |
| 2 (HU2) | `6611ed2` | 2026-12-11 |
| 3 (HU3) | `693d3c9` | 2026-12-11 |
| 4 (HU4) | `3cef968` | 2026-12-12 |
| 5 (HU5) | `964a53b` | 2026-12-12 |

Capturas en la carpeta `sprint7/` de los archivos del proyecto.

## Definición de terminado

Código con comentarios en español, tests en verde (Pest, 535 al cierre, 94 nuevos), Pint sin
errores, build de Vite OK, verificado en Laragon por Claude Code, probado por paola y decisiones
documentadas. Paquete nuevo: solo `bacon/bacon-qr-code` (gratis, BSD).

## Pendiente para más adelante

- Sprint 8: señas con Mercado Pago, lista de espera, estados completado / no vino.
- Textos de WhatsApp editables, vista semanal de la agenda, crear un turno tocando un hueco libre.
- `composer audit` muestra avisos en paquetes que ya estaban (Laravel, Guzzle, Carbon, CommonMark):
  actualizarlos antes del deploy en Hostinger.
