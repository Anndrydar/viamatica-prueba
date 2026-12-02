# 007 · Carga masiva sin contraseñas: activación por enlace

**Estado:** Implementada (RF-10 agregado) · **Origen:** revisión de seguridad de la spec 003

## Problema

El CSV de la carga masiva incluye la contraseña de cada usuario. En consecuencia:

- el administrador **conoce** las contraseñas de las personas que importa;
- las contraseñas quedan **escritas en un archivo** que circula por equipos, correos o carpetas compartidas;
- viajan en la carga útil de cada lote.

La carga útil en sí no es el problema (viaja cifrada por HTTPS y solo se guarda el hash). El riesgo real es que **alguien distinto del titular conozca la contraseña**.

> Cifrar o hashear la contraseña en el navegador **no** resuelve esto: el hash enviado se convierte en la contraseña, y cualquier clave estaría visible en el JavaScript.

## Historias de usuario

- Como **usuario importado**, quiero crear mi propia contraseña para que nadie más la conozca.
- Como **administrador**, quiero importar personas sin inventar ni manejar contraseñas.
- Como **administrador**, quiero ver quién no ha activado su cuenta y reenviarle el enlace.

## Requisitos funcionales

- **RF-1.** El CSV ya no lleva contraseñas. Si el archivo trae una columna `password`, el navegador **la descarta sin enviarla** y lo informa.
- **RF-2.** El API de importación **rechaza** (422) cualquier lote que incluya contraseñas.
- **RF-3.** Las cuentas importadas quedan **pendientes de activación**: se crean con una contraseña aleatoria que nadie conoce y sin fecha de activación.
- **RF-4.** A cada cuenta importada se le envía un correo con un **enlace de activación** de un solo uso, válido 72 horas (configurable). Solo se guarda el SHA-256 del token, igual que en la recuperación.
- **RF-5.** El enlace abre "Activa tu cuenta", donde el usuario crea su contraseña con las reglas habituales. Al hacerlo, la cuenta queda **activada**, el token se marca como usado y se audita `CUENTA_ACTIVADA`.
- **RF-6.** Una cuenta pendiente no puede iniciar sesión. El login responde el mismo mensaje genérico de credenciales incorrectas (sin revelar que existe) y **no suma intentos fallidos**, para que nadie pueda bloquear una cuenta que aún no se activa.
- **RF-7.** "¿Olvidaste tu contraseña?" funciona también para cuentas pendientes y las activa al completarse.
- **RF-8.** El listado muestra el estado **"Pendiente de activación"** y el administrador puede **reenviar el enlace** (invalida los anteriores). El reenvío se audita.
- **RF-10.** Al abrir un enlace de activación o recuperación, la página verifica primero si sigue vigente. Si ya se usó o venció, lo informa de inmediato y ofrece cómo obtener uno nuevo, sin mostrar el formulario. *(Agregado tras la prueba de uso: el formulario aparecía con un enlace ya usado y el error solo se veía al enviar.)*
- **RF-9.** Las cuentas creadas desde el formulario o el registro público siguen igual: se activan al crearse, porque su titular define la contraseña.

## Criterios de aceptación

- **CA-1.** *Dado* un CSV con columna `password`, *cuando* se procesa, *entonces* la carga útil enviada no contiene contraseñas.
- **CA-2.** *Dado* un lote con `password`, *cuando* llega al API, *entonces* responde 422.
- **CA-3.** *Dado* un lote válido, *entonces* cada cuenta creada queda pendiente, tiene un token de activación vigente y se envía un correo de activación.
- **CA-4.** *Dado* un enlace de activación válido, *cuando* el usuario define su contraseña, *entonces* puede iniciar sesión con ella y la cuenta queda activada.
- **CA-5.** *Dado* un enlace ya usado o vencido, *entonces* responde 422.
- **CA-6.** *Dado* una cuenta pendiente, *cuando* alguien intenta iniciar sesión, *entonces* recibe 401 genérico y `intentos_fallidos` no aumenta.
- **CA-7.** *Dado* un administrador, *cuando* reenvía la activación, *entonces* el enlace anterior deja de servir y el nuevo funciona.
- **CA-9.** *Dado* un enlace ya usado, *cuando* se abre, *entonces* la página informa que no es válido y no muestra el formulario.
- **CA-8.** *Dado* un usuario común, *cuando* intenta reenviar una activación, *entonces* recibe 403.

## Contrato del API

- `POST /api/usuarios/importar`: igual que en la spec 003, **sin** `password` en las filas (si viene: 422). Cada fila creada informa `activacion_enviada: true|false`.
- `POST /api/usuarios/{id}/reenviar-activacion` (administrador) → `200 { "message": "Enlace de activación reenviado." }`; 422 si la cuenta ya está activada.
- `POST /api/restablecer-password`: sin cambios; sirve para recuperación y para activación.
- `POST /api/verificar-enlace` `{ email, token }` → `200 { "valido": true|false }`. Con el límite `restablecer` (10/min por IP); el token de 64 caracteres hace inviable adivinarlo.
- `UsuarioResource` agrega `pendiente_activacion` (booleano).

## Plan técnico

- **Datos:** columna `usuarios.activado_at` (las cuentas existentes se marcan activadas en la migración); columna `recuperaciones_password.tipo` (`RECUPERACION` | `ACTIVACION`).
- **Backend:** `ActivacionCuentaService` (emitir token y correo, reutilizando la tabla de recuperación); `RecuperacionPasswordService::restablecer` activa la cuenta si estaba pendiente; `AuthService` no suma intentos ni revela cuentas pendientes; `UsuarioService::crear` acepta crear una cuenta pendiente.
- **Correo:** `ActivacionCuentaMail` con su plantilla. Se envía después de la transacción de creación; si falla, la fila queda creada y se informa que hay que reenviar el enlace.
- **Frontend:** el CSV deja de tener `password` (plantilla, validación y carga útil); página "Activa tu cuenta" reutilizando la de restablecer; estado "Pendiente de activación" y acción "Reenviar activación" en el listado.
- **Mejora futura:** con muchos usuarios, el envío de correos debería ir a una cola (`ShouldQueue`) para no alargar cada lote.

## Tareas

- [x] Migraciones `activado_at` y `tipo`.
- [x] `ActivacionCuentaService`, `ActivacionCuentaMail` y plantilla.
- [x] Importación sin contraseñas y con envío de activación.
- [x] Activación al restablecer; login de cuentas pendientes.
- [x] Endpoint de reenvío con política y auditoría.
- [x] Frontend: CSV sin contraseñas, página de activación, estado y reenvío.
- [x] Pruebas CA-1 a CA-8.

## Verificación

- **Backend:** `ActivacionCuentaTest` (CA-3 a CA-8, olvido de contraseña sobre una cuenta pendiente y filtro del listado) e `ImportacionTest` (CA-2).
- **Frontend:** `importacion.test.js` (CA-1: la columna `password` se descarta y no viaja) y `useImportacion.test.jsx` (la carga útil no contiene contraseñas).
- **Punta a punta en Edge:** CSV con columna `password` → aviso de descarte → carga útil sin contraseñas → 2 cuentas creadas con enlace → login rechazado antes de activar → "Activa tu cuenta" → login con la contraseña creada por el titular → el enlace no se puede reutilizar.

## Decisiones de la implementación

- **`activacion_pendiente` booleano con valor por defecto `false`** en lugar de una fecha `activado_at`: todos los caminos de creación existentes (formulario, registro, seeders, pruebas) siguen produciendo cuentas activas sin cambios. Solo la importación marca la cuenta como pendiente (seguro por defecto).
- El mensaje de enlace inválido pasó a ser neutro ("El enlace no es válido, ya se usó o venció."), porque la misma pantalla sirve para recuperar y para activar.
