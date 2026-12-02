# 005 · Recuperar el acceso con una sesión abierta

**Estado:** Implementada · **Origen:** incidente durante la sustentación

## Problema

Durante la sustentación, `Admin2026` no pudo iniciar sesión: el sistema respondía "Ya existe una sesión activa".

**Causa raíz** (verificada en la tabla `sesiones`): la sesión se inició a las 19:13, su última actividad fue a las 19:36 y seguía abierta hasta las 03:13 (8 horas). El frontend guardaba el token en `sessionStorage`, que el navegador borra al cerrar la pestaña. Al cerrarla, el token se perdió, pero la sesión siguió abierta en el servidor y la regla de sesión única bloqueó todo nuevo ingreso durante 8 horas. Era una **sesión huérfana**.

## Historias de usuario

- Como **usuario**, si cierro el navegador sin cerrar sesión, quiero volver a entrar sin esperar horas ni pedir ayuda.
- Como **usuario**, si mi sesión quedó abierta en otro equipo, quiero cerrarla y entrar aquí demostrando que conozco mi contraseña.
- Como **responsable de seguridad**, quiero que se mantenga la regla de una sola sesión activa.

## Requisitos funcionales

- **RF-1. Expiración por inactividad.** Una sesión sin actividad durante 30 minutos (configurable) se cierra con `motivo_cierre = INACTIVIDAD`. Se conserva la expiración absoluta de 8 horas.
- **RF-2.** El login considera cerrada una sesión activa que ya superó la inactividad o la expiración, y permite ingresar.
- **RF-3. Reemplazo de sesión.** Si existe una sesión activa vigente y la contraseña es correcta, la respuesta 409 indica `puede_reemplazar: true` e informa cuándo se inició la otra sesión. El usuario puede reenviar el login con `cerrar_sesion_anterior: true`: la sesión anterior se cierra (`REEMPLAZADA`), su token se revoca y se crea la nueva. Sigue habiendo **una sola sesión activa**.
- **RF-4.** Sin contraseña correcta no se informa nada de la otra sesión (no se filtra información).
- **RF-5.** El reemplazo se audita (`SESION_REEMPLAZADA`) y ocurre en la misma transacción con bloqueo de fila, así que es seguro ante solicitudes simultáneas.
- **RF-6. Persistencia del token.** El token se guarda en `localStorage`: cerrar la pestaña o el navegador no lo pierde, y la sesión se restaura al volver. Al cerrar sesión en una pestaña, las demás también salen.
- **RF-7. Aviso de inactividad.** Dos minutos antes de cerrarse por inactividad, el frontend pregunta "¿Sigues ahí?" con el botón "Continuar", que renueva la actividad.
- **RF-8.** El mensaje del 401 indica el motivo: "Tu sesión se cerró por inactividad" o "Tu sesión expiró".

## Criterios de aceptación

- **CA-1.** *Dado* una sesión sin actividad hace más de 30 minutos, *cuando* se usa su token, *entonces* recibe 401 y la sesión queda cerrada con `INACTIVIDAD`.
- **CA-2.** *Dado* una sesión abierta e inactiva hace más de 30 minutos, *cuando* el mismo usuario inicia sesión, *entonces* entra sin error.
- **CA-3.** *Dado* una sesión activa y vigente, *cuando* el usuario ingresa con la contraseña correcta, *entonces* recibe 409 con `puede_reemplazar: true`.
- **CA-4.** *Dado* el caso CA-3, *cuando* reenvía con `cerrar_sesion_anterior: true`, *entonces* entra, la sesión anterior queda `REEMPLAZADA`, su token ya no funciona y hay exactamente una sesión activa.
- **CA-5.** *Dado* una sesión activa, *cuando* se envía `cerrar_sesion_anterior: true` con una contraseña incorrecta, *entonces* recibe 401, la otra sesión sigue abierta y el intento cuenta para el bloqueo.
- **CA-6.** *Dado* el caso CA-3 sin el indicador, *entonces* se mantiene el 409 original (regla de sesión única intacta).

## Contrato del API

`POST /api/login` acepta `cerrar_sesion_anterior` (booleano, opcional). Respuesta 409 con contraseña correcta:

```json
{ "status": 409, "message": "Ya existe una sesión activa para este usuario.",
  "puede_reemplazar": true, "sesion_activa": { "iniciada_at": "2026-12-01T19:13:59Z" } }
```

## Plan técnico

- `config/seguridad.php`: `sesion.inactividad_minutos` (30) y `sesion.duracion_horas` (8).
- `AuthService::login()`: cerrar sesiones vencidas o inactivas antes de evaluar; rama de reemplazo dentro de la transacción existente (`lockForUpdate`).
- `VerificarSesionActiva`: validar la inactividad y devolver el motivo en el mensaje.
- Frontend: `tokenStore` con `localStorage` y evento `storage` para sincronizar pestañas; diálogo de reemplazo en `Login.jsx`; hook `useInactividad` con aviso.
- **Riesgo aceptado:** `localStorage` es accesible a JavaScript igual que `sessionStorage` (mismo riesgo ante XSS). La alternativa robusta, cookies `HttpOnly` con Sanctum SPA, requiere el mismo dominio y queda como mejora futura.

## Tareas

- [x] Configuración de duración e inactividad.
- [x] Inactividad en el middleware y en el login.
- [x] Reemplazo de sesión con auditoría.
- [x] `localStorage` y sincronización entre pestañas.
- [x] Diálogo de reemplazo y aviso de inactividad en el frontend.
- [x] Pruebas CA-1 a CA-6.
