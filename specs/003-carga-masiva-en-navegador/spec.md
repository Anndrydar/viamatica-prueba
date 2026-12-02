# 003 · Carga masiva procesada en el navegador

**Estado:** Aprobada · **Origen:** revisión de la sustentación

## Problema

Hoy el archivo CSV completo se sube al servidor y se procesa allí. El usuario no ve qué filas tienen errores hasta después de enviarlo, y el servidor recibe y lee archivos arbitrarios.

## Historias de usuario

- Como **administrador**, quiero revisar las filas del archivo antes de enviarlas para corregir los errores primero.
- Como **administrador**, quiero ver el avance cuando cargo muchas filas.
- Como **responsable de seguridad**, quiero que el servidor no reciba archivos, solo datos estructurados que valida de nuevo.

## Requisitos funcionales

- **RF-1.** El archivo se lee y se interpreta en el navegador. El archivo nunca se envía al servidor.
- **RF-2.** Se admite CSV con separador `,` o `;`, comillas (incluidas comas y saltos de línea dentro de comillas), BOM UTF-8 y finales de línea Windows o Unix. Máximo 1000 filas y 2 MB.
- **RF-3.** Columnas obligatorias: `nombres`, `apellidos`, `identificacion`, `username`, `password`. Opcionales: `fecha_nacimiento`, `tipo_usuario`. Si faltan columnas obligatorias, se informa antes de continuar.
- **RF-4.** Cada fila se valida en el navegador con las mismas reglas del formulario, y se marcan los duplicados dentro del archivo.
- **RF-5.** Se muestra una vista previa en tres pasos: **1. Seleccionar archivo → 2. Revisar → 3. Resultado**, con el número de filas válidas y con errores, y el detalle de cada error por número de línea.
- **RF-6.** Solo se envían las filas válidas, como JSON y en lotes de 200, con una barra de progreso.
- **RF-7.** El servidor valida de nuevo cada fila (nunca confía en el cliente), conserva la idempotencia (identificación o username existentes → "Ya existía") y guarda cada fila en su propia transacción.
- **RF-8.** El resultado final combina los errores detectados en el navegador y los del servidor, con la opción de descargar las filas no creadas como CSV para corregirlas.

## Criterios de aceptación

- **CA-1.** *Dado* un CSV con filas válidas e inválidas, *cuando* se selecciona, *entonces* se ve la vista previa con cada error en su línea, sin ninguna llamada al servidor.
- **CA-2.** *Dado* un CSV sin la columna `username`, *cuando* se selecciona, *entonces* se informa la columna faltante y no se puede continuar.
- **CA-3.** *Dado* la vista previa, *cuando* se procesa, *entonces* el servidor recibe JSON (no `multipart/form-data`) solo con las filas válidas.
- **CA-4.** *Dado* que el mismo archivo se procesa dos veces, *entonces* la segunda vez no se crea ningún usuario.
- **CA-5.** *Dado* una fila que el navegador consideró válida pero el servidor rechaza, *entonces* aparece como error con el mensaje del servidor.
- **CA-6.** *Dado* un usuario común, *cuando* llama al endpoint de importación, *entonces* recibe 403.
- **CA-7.** *Dado* más de 200 filas en una solicitud, *entonces* el servidor responde 422.

## Contrato del API

`POST /api/usuarios/importar` (administrador), `Content-Type: application/json`

```json
{ "filas": [ { "fila": 2, "nombres": "…", "apellidos": "…", "identificacion": "…",
               "fecha_nacimiento": "1998-05-15", "username": "…", "password": "…",
               "tipo_usuario": "Usuario" } ] }
```

Respuesta 200:

```json
{ "message": "Lote procesado.",
  "data": { "resumen": { "total": 1, "creados": 1, "duplicados": 0, "errores": 0 },
            "filas": [ { "fila": 2, "estado": "CREADO", "email": "…", "mensajes": [] } ] } }
```

## Plan técnico

- **Frontend:** `utils/csv.js` (intérprete CSV propio, sin dependencias, probado contra los casos de RF-2); `hooks/useImportacion.js` (estado de los 3 pasos, lotes y progreso); `pages/Importar.jsx` rediseñada.
- **Backend:** `ImportarUsuariosRequest` valida la estructura (1 a 200 filas); `ImportacionUsuariosService::importarFilas()` reutiliza la validación por fila, la detección de duplicados y `UsuarioService::crear`. Se elimina la lectura de archivos del servidor.
- **Seguridad:** las contraseñas siguen viajando en el cuerpo HTTPS, igual que en el formulario; nunca se registran en logs ni en la auditoría.

## Tareas

- [ ] `utils/csv.js` con los casos de RF-2.
- [ ] Validación por fila en el navegador (reutiliza `utils/validaciones.js`).
- [ ] Asistente de 3 pasos con vista previa y progreso.
- [ ] Envío por lotes de 200 filas.
- [ ] `ImportarUsuariosRequest` y `importarFilas()`.
- [ ] Descarga de filas no creadas.
- [ ] Pruebas CA-3 a CA-7 (backend) y verificación manual de CA-1, CA-2 y CA-5.
