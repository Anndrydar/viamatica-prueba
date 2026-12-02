# 006 · Confirmaciones en el CRUD de usuarios

**Estado:** Aprobada · **Origen:** revisión de la sustentación

## Problema

En la pantalla **Usuarios**, al crear o editar un usuario, el botón "Guardar" envía los datos de inmediato. No hay oportunidad de revisar lo que se va a guardar, y un clic apresurado puede dejar datos equivocados. Al eliminar ya existe una confirmación, pero no nombra claramente a la persona.

## Historias de usuario

- Como **administrador**, quiero confirmar antes de guardar un usuario nuevo o cambios, para revisar lo que se va a registrar.
- Como **administrador**, quiero ver exactamente qué cambió antes de confirmar una edición.
- Como **administrador**, quiero que eliminar siempre pida confirmación y diga a quién afecta.

## Requisitos funcionales

- **RF-1. Crear:** al pulsar "Crear usuario" con el formulario válido, se muestra una confirmación con el resumen de los datos (nombre, identificación, fecha de nacimiento, usuario) y la contraseña oculta. Botones: "Volver a editar" y "Sí, crear usuario".
- **RF-2. Editar:** al pulsar "Guardar cambios", la confirmación muestra **solo los campos modificados**, con el valor anterior y el nuevo. Un cambio de contraseña se muestra como "Se cambiará" (nunca el valor). Botones: "Volver a editar" y "Sí, guardar cambios".
- **RF-3. Sin cambios:** si al editar no se modificó nada, no se pide confirmación ni se llama al API: se informa "No hay cambios para guardar".
- **RF-4. Volver a editar:** cierra la confirmación y conserva todo lo escrito en el formulario.
- **RF-5. Eliminar:** siempre pide confirmación, nombra a la persona (nombre y usuario) y explica la consecuencia.
- **RF-6.** Las validaciones del formulario se ejecutan **antes** de la confirmación: solo se confirma lo que es válido. Si el servidor rechaza los datos (422), los errores se muestran en el formulario.
- **RF-7.** Teclado y lectores de pantalla: la confirmación es un diálogo accesible (foco, Escape para volver).

## Criterios de aceptación

- **CA-1.** *Dado* el formulario de creación válido, *cuando* se pulsa "Crear usuario", *entonces* aparece la confirmación con el resumen y no se llama al API.
- **CA-2.** *Dado* la confirmación, *cuando* se pulsa "Sí, crear usuario", *entonces* se llama al API una sola vez.
- **CA-3.** *Dado* la confirmación, *cuando* se pulsa "Volver a editar", *entonces* el formulario conserva los datos.
- **CA-4.** *Dado* una edición, *cuando* se cambian nombres y estado, *entonces* la confirmación lista solo esos dos campos con su valor anterior y nuevo.
- **CA-5.** *Dado* una edición sin cambios, *cuando* se pulsa "Guardar cambios", *entonces* se informa "No hay cambios para guardar" y no se llama al API.
- **CA-6.** *Dado* un cambio de contraseña, *entonces* la confirmación indica "Se cambiará" sin mostrar la contraseña.
- **CA-7.** *Dado* "Eliminar", *entonces* la confirmación nombra a la persona y su usuario.

## Plan técnico

- `utils/cambios.js`: calcula los campos modificados entre los datos originales y los del formulario (función pura, con pruebas).
- `UsuarioForm.jsx`: al enviar, valida; si es válido, abre la confirmación con el resumen o los cambios; solo al confirmar llama a `onSubmit`.
- Reutilizar `Modal` (diálogo nativo accesible).
- Pruebas en Vitest: `cambios.test.js` y prueba del formulario (CA-1, CA-2, CA-3, CA-5).

## Fuera de alcance

Otras mejoras generales de la interfaz (notificaciones temporales, vista previa del correo, ayudas en estados). Se postergan por decisión del responsable del proyecto.

## Tareas

- [ ] `utils/cambios.js` con pruebas.
- [ ] Confirmación al crear y al editar en `UsuarioForm.jsx`.
- [ ] Mensaje "No hay cambios para guardar".
- [ ] Mensaje de eliminación con nombre y usuario.
- [ ] Pruebas CA-1 a CA-7.
