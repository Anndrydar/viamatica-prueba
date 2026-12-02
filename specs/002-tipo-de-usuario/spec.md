# 002 · Tipo de usuario para todos los usuarios

**Estado:** Aprobada · **Origen:** revisión de la sustentación

## Problema

El tipo de usuario (Administrador o Usuario) existe como rol en la base de datos, pero no se elige al crear una cuenta, no se puede cambiar y no se muestra en todas las pantallas. Algunas cuentas pueden quedar sin tipo.

## Historias de usuario

- Como **administrador**, quiero elegir el tipo de usuario al crear una cuenta para definir sus permisos desde el inicio.
- Como **administrador**, quiero cambiar el tipo de un usuario común para promoverlo a administrador.
- Como **cualquier usuario**, quiero ver mi tipo de usuario para entender qué puedo hacer en el sistema.

## Requisitos funcionales

- **RF-1.** Toda cuenta tiene exactamente un tipo de usuario. Las cuentas existentes sin tipo reciben "Usuario".
- **RF-2.** Los tipos disponibles se leen de la tabla `roles` (no se fijan en el código del frontend).
- **RF-3.** Al crear un usuario, el administrador elige el tipo (obligatorio). Por defecto: "Usuario".
- **RF-4.** El administrador puede cambiar el tipo de un usuario común. No puede cambiar su propio tipo (evita quedarse sin administradores) ni el de otro administrador (regla existente).
- **RF-5.** El usuario común no puede cambiar su tipo. El registro público siempre crea "Usuario".
- **RF-6.** La carga masiva acepta una columna opcional `tipo_usuario`; vacía = "Usuario"; un valor inexistente es un error de esa fila.
- **RF-7.** El tipo se muestra en: listado de usuarios (columna y filtro), bienvenida, mi cuenta y menú lateral.
- **RF-8.** El cambio de tipo queda auditado (`CAMBIO_TIPO_USUARIO`, con el tipo anterior y el nuevo).

## Criterios de aceptación

- **CA-1.** *Dado* un administrador, *cuando* crea un usuario con tipo "Administrador", *entonces* la cuenta tiene ese rol y aparece como "Administrador" en el listado.
- **CA-2.** *Dado* un administrador, *cuando* cambia un usuario común a "Administrador", *entonces* el cambio se guarda, se audita y la fila pasa a "Protegido".
- **CA-3.** *Dado* un administrador, *cuando* intenta cambiar su propio tipo, *entonces* recibe 422.
- **CA-4.** *Dado* un usuario común, *cuando* envía `tipo_usuario` al editar su cuenta, *entonces* recibe 422.
- **CA-5.** *Dado* el registro público, *cuando* envía `tipo_usuario`, *entonces* recibe 422 y no se crea la cuenta.
- **CA-6.** *Dado* un tipo inexistente, *cuando* se crea un usuario, *entonces* recibe 422.
- **CA-7.** *Dado* que se ejecutan las migraciones, *entonces* no queda ninguna cuenta sin tipo.

## Contrato del API

- `GET /api/tipos-usuario` (administrador) → `{ "data": [{ "id": 1, "nombre": "Administrador", "descripcion": "…" }, …] }`
- `POST /api/usuarios` y `PUT /api/usuarios/{id}` aceptan `tipo_usuario` (nombre del rol).
- `UsuarioResource` agrega `tipo_usuario` (texto).

## Plan técnico

- Se conserva la tabla `usuario_rol` (N:M) por compatibilidad y crecimiento futuro; la regla "un solo tipo" se aplica en el servicio con `sync()`.
- Migración de datos idempotente que asigna "Usuario" a las cuentas sin rol.
- Validación `Rule::exists('roles', 'nombre')` y `Rule::prohibitedIf()` para los casos no permitidos.
- `UsuarioService::asignarTipo()` dentro de la transacción de creación o edición.

## Tareas

- [ ] Migración de datos: cuentas sin rol → "Usuario".
- [ ] Endpoint `GET /api/tipos-usuario`.
- [ ] Validación en creación, edición y registro.
- [ ] Asignación y auditoría en `UsuarioService`.
- [ ] Columna `tipo_usuario` opcional en la carga masiva.
- [ ] `tipo_usuario` en `UsuarioResource`.
- [ ] Frontend: selector en el formulario, columna en el listado, dato en bienvenida, mi cuenta y menú.
- [ ] Pruebas CA-1 a CA-7.
