# 006 · Interfaces más intuitivas

**Estado:** Aprobada · **Origen:** revisión de la sustentación

## Problema

Varias acciones dependen de íconos sin texto, los mensajes de éxito quedan fijos en la pantalla, algunas reglas (cómo se genera el correo, por qué una cuenta está protegida o bloqueada) no se explican y el usuario no sabe qué pasará antes de actuar.

## Principios

1. **Decir antes de hacer:** cada acción explica su consecuencia antes de ejecutarse.
2. **Texto junto a los íconos** en las acciones principales.
3. **Explicar las reglas en el lugar donde aplican**, no en un manual.
4. **Confirmaciones breves que se cierran solas;** errores que permanecen hasta corregirse.

## Requisitos funcionales

- **RF-1. Notificaciones:** los mensajes de éxito aparecen como notificaciones temporales (4 segundos, anunciadas a lectores de pantalla) en lugar de alertas fijas.
- **RF-2. Acciones de la tabla:** botones con ícono y texto ("Editar", "Desbloquear", "Eliminar"). En la fila de otro administrador, una etiqueta "Protegido" con su explicación ("Un administrador no puede modificar a otro administrador").
- **RF-3. Estados explicados:** las etiquetas Activo, Inactivo y Bloqueado muestran al pasar el cursor o al enfocar qué significan y qué hacer.
- **RF-4. Correo en vivo:** al escribir nombres y apellidos en el formulario de creación, se muestra el correo que se generará ("jpiguavel@mail.com, o con un número si ya existe").
- **RF-5. Formulario guiado:** cada campo indica su formato antes del error; el formulario se divide en "Datos personales" y "Acceso".
- **RF-6. Login:** se informa que la cuenta se bloquea tras 3 intentos fallidos; los errores dicen qué hacer a continuación.
- **RF-7. Sesión por vencer:** un aviso visible cuando faltan 5 minutos para la expiración absoluta.
- **RF-8. Cabeceras de página:** cada pantalla explica en una línea para qué sirve.
- **RF-9. Accesibilidad:** se mantienen los criterios actuales (foco visible, `aria-*`, teclado); las notificaciones usan `aria-live`.

## Criterios de aceptación

- **CA-1.** *Dado* que se crea un usuario, *entonces* aparece una notificación que desaparece sola y anuncia el correo asignado.
- **CA-2.** *Dado* el listado, *entonces* cada acción muestra texto y la fila de otro administrador explica por qué está protegida.
- **CA-3.** *Dado* el formulario de creación, *cuando* se escribe "Juan Alberto" y "Piguave Loor", *entonces* se muestra `jpiguavel@mail.com` como correo previsto.
- **CA-4.** *Dado* el login, *entonces* se ve la regla de bloqueo antes de equivocarse.
- **CA-5.** *Dado* que faltan 5 minutos para que expire la sesión, *entonces* se muestra un aviso.

## Plan técnico

- Componente `Toaster` y hook `useNotificaciones` (contexto) con `aria-live="polite"`.
- `utils/correo.js`: misma regla que `GeneradorCorreoService` (inicial del primer nombre + primer apellido + inicial del segundo apellido, sin tildes, en minúsculas). Es solo una vista previa: el servidor asigna el definitivo.
- Ajustes en `Usuarios.jsx`, `UsuarioForm.jsx`, `Login.jsx`, `Layout.jsx`, `ui.jsx` y `styles.css`.

## Tareas

- [ ] Notificaciones temporales.
- [ ] Acciones con texto y explicación de "Protegido".
- [ ] Ayudas en estados y campos.
- [ ] Vista previa del correo.
- [ ] Mensajes de login y aviso de sesión por vencer.
- [ ] Verificación manual de CA-1 a CA-5.
