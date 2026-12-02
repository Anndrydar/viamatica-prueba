# 003 · Carga masiva procesada en el navegador

**Estado:** Implementada · **Origen:** revisión de la sustentación

## Problema

Hoy el archivo CSV completo se sube al servidor y se procesa allí. El usuario no ve qué filas tienen errores hasta después de enviarlo, y el servidor recibe y lee archivos arbitrarios.

## Historias de usuario

- Como **administrador**, quiero revisar las filas del archivo antes de enviarlas para corregir los errores primero.
- Como **administrador**, quiero ver el avance cuando cargo muchas filas.
- Como **responsable de seguridad**, quiero que el servidor no reciba archivos, solo datos estructurados que valida de nuevo.

## Requisitos funcionales

- **RF-1.** El archivo se lee y se interpreta en el navegador. El archivo nunca se envía al servidor.
- **RF-2.** Se admite CSV con separador `,` o `;`, comillas (incluidas comas y saltos de línea dentro de comillas), BOM UTF-8 y finales de línea Windows o Unix. Máximo 1000 filas y 2 MB.
- **RF-3.** Columnas obligatorias: `nombres`, `apellidos`, `identificacion`, `username`, `password`. Opcional: `fecha_nacimiento`. Si faltan columnas obligatorias, se informa antes de continuar. Las cuentas importadas siempre son de tipo "Usuario" (elegir el tipo está fuera de alcance según la spec 002, y el CSV no debe ser una vía para crear administradores).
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
               "fecha_nacimiento": "1998-05-15", "username": "…", "password": "…" } ] }
```

Respuesta 200:

```json
{ "message": "Lote procesado.",
  "data": { "resumen": { "total": 1, "creados": 1, "duplicados": 0, "errores": 0 },
            "filas": [ { "fila": 2, "estado": "CREADO", "email": "…", "mensajes": [] } ] } }
```

## Plan técnico

- **Frontend:** `utils/csv.js` (intérprete CSV propio, sin dependencias de ejecución) y `utils/importacion.js` (validación por fila), ambos con pruebas automatizadas en **Vitest** que cubren los casos de RF-2; `hooks/useImportacion.js` (estado de los 3 pasos, lotes y progreso); `pages/Importar.jsx` rediseñada.
- **Backend:** `ImportarUsuariosRequest` valida la estructura (1 a 200 filas); `ImportacionUsuariosService::importarFilas()` reutiliza la validación por fila, la detección de duplicados y `UsuarioService::crear`. Se elimina la lectura de archivos del servidor.
- **Errores de red y límites:** si un lote recibe 429, se espera el tiempo indicado (`retry_after`) y se reintenta hasta 3 veces; si falla definitivamente, sus filas se marcan como error y se continúa con el resto.
- **Seguridad:** las contraseñas siguen viajando en el cuerpo HTTPS, igual que en el formulario; nunca se registran en logs ni en la auditoría.

## Tareas

- [x] `utils/csv.js` con pruebas Vitest de los casos de RF-2.
- [x] Validación por fila en el navegador (reutiliza `utils/validaciones.js`).
- [x] Asistente de 3 pasos con vista previa y progreso.
- [x] Envío por lotes de 200 filas.
- [x] `ImportarUsuariosRequest` y `importarFilas()`.
- [x] Descarga de filas no creadas.
- [x] Pruebas CA-3 a CA-7 (backend) y verificación manual de CA-1, CA-2 y CA-5.

## Verificación

- **Backend:** `ImportacionTest` (CA-3 a CA-7, más "no acepta archivos" y "lote vacío").
- **Frontend:** `csv.test.js` y `importacion.test.js` (19 pruebas; CA-1, CA-2 y los casos de RF-2).
- **Punta a punta:** `docs/usuarios_demo.csv` interpretado con el código del navegador. Se enviaron solo las 4 filas válidas; el servidor creó 3 y detectó 1 ya existente (CA-5). Un segundo envío no creó ninguna (CA-4).
- **Concurrencia (revisión posterior):** el mismo lote enviado por 3 administradores a la vez crea exactamente 3 cuentas, sin duplicados. Se detectó que quien perdía la carrera veía "No se pudo guardar la fila" y se escribía un error en el log. Se corrigió: la violación del índice único (`UniqueConstraintViolationException`) se reporta como `DUPLICADO` ("Otra carga simultánea ya registró…"). Prueba: `test_una_carrera_con_otra_carga_se_reporta_como_duplicado_y_no_como_error`.
- **Defecto encontrado en uso real:** en desarrollo, la importación quedaba en "Creando usuarios…" sin enviar nada. Causa: `useImportacion` marcaba el componente como desmontado y no lo volvía a marcar al remontar (React `StrictMode` monta, desmonta y remonta). Las pruebas no lo detectaban porque probaban funciones y el API, no el hook montado. Corrección: la marca se establece en el propio efecto. Regresión cubierta por `useImportacion.test.jsx` (falla con el defecto, pasa con la corrección) y verificada en Edge con el flujo completo.
