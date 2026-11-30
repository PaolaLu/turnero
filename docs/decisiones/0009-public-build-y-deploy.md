# 0009. Assets compilados (public/build) y forma de deploy

- **Estado:** Propuesta (se decide en el sprint de instalación/venta)
- **Fecha:** 2026-11-25
- **Decidieron:** pendiente

## Contexto
En Hostinger no se corre Node: hay que subir `public/build` ya compilado. Hoy `public/build`
está en `.gitignore` (lo que trae Laravel).

## Opciones
1. **Paquete ZIP de release**: `npm run build` y `composer install --no-dev` en local, y se arma
   un ZIP para subir por el administrador de archivos o SSH. Encaja con la venta en Mercado Libre
   (el comprador recibe un ZIP).
2. **Deploy por Git de Hostinger**: obliga a commitear `public/build`, o a compilar en GitHub
   Actions y publicar en una rama de deploy.

## Recomendación inicial
Opción 1 para los compradores, con un script que arme el ZIP. Se confirma en el sprint de
instalación/venta.
