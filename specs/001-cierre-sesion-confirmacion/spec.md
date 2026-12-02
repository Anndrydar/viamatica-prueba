# 001 · Cierre de sesión con confirmación

**Estado:** Implementada · **Origen:** revisión de la sustentación

## Problema

El botón de cierre de sesión es un ícono sin texto que cierra la sesión al primer clic. Es fácil pulsarlo por error y perder lo que se estaba haciendo, y no es evidente qué hace.

## Historias de usuario

- Como **usuario**, quiero ver claramente un botón "Cerrar sesión" para saber cómo salir del sistema.
- Como **usuario**, quiero que se me pida confirmación antes de salir para no cerrar la sesión por accidente.

## Requisitos funcionales

- **RF-1.** El menú lateral muestra un botón con ícono y el texto "Cerrar sesión", visible en escritorio y móvil.
- **RF-2.** Al pulsarlo se abre un diálogo de confirmación que explica la consecuencia y ofrece "Cancelar" y "Cerrar sesión".
- **RF-3.** Al confirmar, se llama a `POST /api/logout`, se limpia la sesión local y se redirige al login con el aviso "Cerraste sesión correctamente".
- **RF-4.** Si el servidor no responde, la sesión local se limpia igual (el token deja de usarse) y se informa al usuario.
- **RF-5.** Mientras se procesa, el botón de confirmación muestra un indicador de carga y no admite un segundo clic.

## Criterios de aceptación

- **CA-1.** *Dado* un usuario autenticado, *cuando* pulsa "Cerrar sesión", *entonces* ve un diálogo y la sesión sigue abierta.
- **CA-2.** *Dado* el diálogo abierto, *cuando* pulsa "Cancelar" o la tecla Escape, *entonces* el diálogo se cierra y sigue en la misma pantalla.
- **CA-3.** *Dado* el diálogo abierto, *cuando* confirma, *entonces* llega al login con el aviso de cierre y la sesión queda cerrada en el servidor (`motivo_cierre = CIERRE_MANUAL`).
- **CA-4.** *Dado* que el servidor no responde, *cuando* confirma, *entonces* llega igualmente al login.

## Casos borde

- Doble clic en confirmar: un solo `POST /api/logout`.
- La sesión ya había expirado en el servidor: el 401 se trata como cierre exitoso.

## Plan técnico

- Reutilizar `ConfirmDialog` (`<dialog>` nativo: foco atrapado y Escape).
- `Layout.jsx`: botón con texto y estado del diálogo.
- `AuthContext.logout()`: limpiar siempre en `finally`; devolver si el servidor confirmó.
- Aviso en el login mediante el estado de navegación (`state.aviso`).

## Tareas

- [x] Botón "Cerrar sesión" con texto en `Layout.jsx`.
- [x] Diálogo de confirmación con estado de carga.
- [x] Aviso en `Login.jsx` tras cerrar sesión.
- [x] `AuthContext.logout()` siempre limpia la sesión local y devuelve si el servidor confirmó.
- [ ] Verificación manual de CA-1 a CA-4 (pasos abajo).

## Verificación manual

| CA | Pasos | Resultado esperado |
|---|---|---|
| CA-1 | Ingresar y pulsar "Cerrar sesión" en el menú lateral | Se abre el diálogo "¿Cerrar sesión?" y la sesión sigue abierta |
| CA-2 | Con el diálogo abierto, pulsar "Cancelar" o la tecla Escape | El diálogo se cierra; se sigue en la misma pantalla |
| CA-3 | Confirmar con "Cerrar sesión" | Login con el aviso verde "Cerraste sesión correctamente." y la sesión `CIERRE_MANUAL` en la tabla `sesiones` |
| CA-4 | Detener el backend y confirmar el cierre | Login con el aviso de que no se pudo confirmar con el servidor |
