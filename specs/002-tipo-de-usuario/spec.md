# 002 · Tipo de usuario visible para todos los usuarios

**Estado:** Implementada · **Origen:** revisión de la sustentación

## Problema

En la pantalla **Usuarios**, solo los administradores muestran una etiqueta ("Admin"). Los usuarios comunes no muestran nada, así que no se ve de un vistazo qué tipo tiene cada cuenta. Además, una cuenta creada fuera del flujo normal podría quedar sin tipo.

> **Aclaración del evaluador:** se pide una columna "Tipo de usuario" que muestre el tipo de **todas** las cuentas, tanto Administrador como Usuario. No se pide elegir ni cambiar el tipo desde la interfaz.

## Historias de usuario

- Como **administrador**, quiero ver en el listado el tipo de cada cuenta para identificar rápidamente a los administradores y a los usuarios comunes.
- Como **cualquier usuario**, quiero ver mi tipo de usuario para entender qué puedo hacer en el sistema.

## Requisitos funcionales

- **RF-1.** Toda cuenta tiene un tipo de usuario. Las cuentas existentes sin tipo reciben "Usuario" mediante una migración de datos.
- **RF-2.** El API expone `tipo_usuario` en cada usuario ("Administrador" o "Usuario"), leído de la tabla `roles`.
- **RF-3.** La pantalla **Usuarios** tiene una columna "Tipo de usuario" con una etiqueta para cada fila: "Administrador" o "Usuario", con estilos distintos.
- **RF-4.** El filtro por tipo del listado usa la misma denominación ("Tipo de usuario").
- **RF-5.** El tipo también se muestra en la bienvenida, en mi cuenta y en el menú lateral.
- **RF-6.** Un usuario sin rol asignado (caso anómalo) se muestra como "Sin tipo", sin romper la pantalla.

## Criterios de aceptación

- **CA-1.** *Dado* el listado de usuarios, *entonces* cada fila muestra su tipo: "Administrador" o "Usuario".
- **CA-2.** *Dado* `GET /api/usuarios` o `GET /api/usuarios/{id}`, *entonces* cada usuario incluye `tipo_usuario`.
- **CA-3.** *Dado* que se ejecutan las migraciones, *entonces* no queda ninguna cuenta sin tipo.
- **CA-4.** *Dado* un usuario común en su bienvenida, *entonces* ve "Tipo de usuario: Usuario".

## Fuera de alcance

Elegir o cambiar el tipo desde la interfaz. Si se requiere más adelante, se especificará por separado, porque implica reglas de seguridad: quién puede promover a administrador y cómo evitar quedarse sin administradores.

## Plan técnico

- Migración de datos idempotente: cuentas sin rol → "Usuario".
- `UsuarioResource`: campo `tipo_usuario` (primer rol cargado, o `null`).
- Frontend: columna y etiqueta en `Usuarios.jsx`; dato en `Bienvenida.jsx`, `MiCuenta.jsx` y `Layout.jsx`.

## Tareas

- [x] Migración de datos.
- [x] `tipo_usuario` en `UsuarioResource`.
- [x] Columna "Tipo de usuario" en el listado y etiqueta del filtro.
- [x] Tipo en bienvenida, mi cuenta y menú (componente `TipoUsuarioBadge`).
- [x] Pruebas CA-2, CA-3 y CA-4; verificación manual de CA-1.

## Decisiones y hallazgos de la implementación

- **Varios roles:** si una cuenta tuviera más de un rol, se muestra "Administrador", porque es el que define los permisos (`User::tipoUsuario()`).
- **Fechas de asignación:** la relación usuario-rol no registraba `created_at` en `usuario_rol`. Se agregó `withTimestamps()` para conservar cuándo se asignó cada tipo.
- **Cuenta con dos roles en desarrollo:** `JuanP2026` tenía "Administrador" además de "Usuario", asignado fuera de la aplicación (sin auditoría). La interfaz lo muestra correctamente como "Administrador". Como la aplicación no permite cambiar tipos (fuera de alcance), cualquier asignación de roles debe hacerse por un proceso controlado.
