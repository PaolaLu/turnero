# 0005. PWA instalable hecha a mano, sin cachear páginas

- **Estado:** Aceptada
- **Fecha:** 2026-11-30
- **Decidieron:** paola, Claude

## Contexto
El turnero tiene que poder instalarse como app en el celular y en la compu, sin tiendas de apps
y sin servicios pagos.

## Decisión
- **Manifest dinámico** en la ruta `/manifest.webmanifest` (`PwaManifestController`): toma el
  nombre y la descripción del negocio, y devuelve el `Content-Type` correcto aunque el hosting no
  conozca la extensión `.webmanifest`.
- **Íconos y logo con rutas relativas** (`/icons/...`, `/storage/...`): el navegador los resuelve
  con el mismo protocolo y dominio, así no hay problemas de http/https detrás de un proxy.
- **Service worker propio** (`public/sw.js`), sin librerías. **No guarda páginas en caché**: los
  turnos tienen que verse siempre actualizados. Si no hay conexión, muestra `public/offline.html`.
- **Íconos PNG propios** (192, 512, maskable y apple-touch).
- **Tipografía del sistema**: sin fuentes de un CDN externo (más rápido y funciona offline).

## Alternativas descartadas
- **Paquetes PWA para Laravel o Workbox**: agregan dependencias y caché agresivo que puede mostrar
  datos viejos.

## Consecuencias
- Chrome solo deja instalar con **HTTPS** (o `localhost`). En Laragon hay que activar SSL; en
  Hostinger el SSL es gratis.
- El ícono de la app instalada es el genérico (calendario). Usar el logo del negocio como ícono
  queda para más adelante (requiere generar PNG de varios tamaños).
- Si se cambia `sw.js`, hay que subir la constante `VERSION` para que se actualice en los celulares.
