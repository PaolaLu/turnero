# 0030. Imagen del negocio: color de marca, portada, íconos y estados

- **Estado:** Aceptada
- **Fecha:** 2026-12-11
- **Decidieron:** paola (PM/dev), Claude

## Contexto
El turnero se vende a negocios distintos (Sprint 7, épica 7 "Imagen y difusión"). Todos se veían
iguales, en índigo y con el ícono de calendario, y los estados de turno tenían colores distintos en
cada pantalla. Tailwind se compila en la compu (`npm run build`) y en Hostinger no se puede
recompilar, así que el color tiene que cambiar sin volver a compilar.

## Decisión
- **8 colores cerrados** (D1): índigo (por defecto), azul, turquesa, verde, rosa, violeta, naranja y
  grafito, en `App\Support\ColoresDeMarca`. En turquesa, verde, rosa y naranja los tonos 400 a 900
  se corren un paso más oscuro que en Tailwind para que el texto se lea bien (contraste AA de 4.5 a 1,
  controlado por un test).
- **Variables CSS** (D2): Tailwind tiene un color `marca` (`bg-marca-600`, `text-marca-700`...) que
  lee `--marca-50` a `--marca-900`. `resources/css/app.css` trae el índigo por defecto y
  `partials/head.blade.php` escribe las del negocio. Todas las vistas usan `marca-*` (un test controla
  que no quede `indigo-*`). La barra del celular y el manifest de la PWA usan el tono 600.
- **Foto de portada** (D4): columna `negocio.portada_path`, en el disco `uploads` igual que el logo
  (sin `storage:link`), hasta 2 MB. Sin foto, la vidriera usa un degradado con el color de marca.
- **Íconos** (D3): los SVG de Heroicons v2.2 (licencia MIT) copiados en `<x-icono nombre="...">`,
  solo los que se usan. Sin paquete nuevo.
- **Estados** (`<x-estado-turno>`): Confirmado verde con tilde, Falta aprobar/confirmar ámbar con
  reloj, Cancelado y Pasado gris. El mismo componente en Agenda y Mis turnos.
- El Inicio del panel muestra accesos con ícono según el rol.

## Alternativas descartadas
- **Selector libre de color:** con colores claros los textos blancos no se leen.
- **Compilar una hoja de estilos por color:** 8 archivos más que subir y mantener.
- **Paquete blade-heroicons:** gratis, pero suma una dependencia por unos 30 íconos.

## Consecuencias
- Agregar un color es sumar una entrada en `ColoresDeMarca::PALETAS` (el test de contraste la revisa).
- Las pantallas nuevas tienen que usar `marca-*`, nunca un color fijo para lo que es "de la marca".
