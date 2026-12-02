# Especificaciones (Spec-Driven Development)

Cada funcionalidad nueva empieza aquí, **antes de escribir código**. La especificación es la fuente de verdad: el código implementa lo que dice y las pruebas verifican sus criterios de aceptación.

## Flujo

```
1. Especificar  →  2. Planificar  →  3. Tareas  →  4. Implementar  →  5. Verificar
   (qué y por qué)   (cómo, archivos)   (checklist)   (código)          (pruebas = criterios)
```

1. **Especificar:** problema, historias de usuario, requisitos funcionales (`RF-n`), criterios de aceptación en formato *Dado / Cuando / Entonces* y casos borde. No habla de tecnología.
2. **Planificar:** decisiones técnicas, contrato del API, archivos afectados y riesgos.
3. **Tareas:** lista ordenada y verificable. Se marcan al completarse.
4. **Implementar:** solo lo que la especificación pide. Si aparece algo no previsto, primero se actualiza la especificación.
5. **Verificar:** cada criterio de aceptación tiene al menos una prueba automatizada o un paso de verificación manual documentado.

## Convenciones

- Una carpeta por funcionalidad: `NNN-nombre-corto/spec.md`.
- Estados: `Borrador` → `Aprobada` → `Implementada`.
- Los identificadores (`RF-1`, `CA-1`) se citan en las pruebas y en los commits para mantener la trazabilidad.

## Índice

| # | Funcionalidad | Origen | Estado |
|---|---|---|---|
| [001](001-cierre-sesion-confirmacion/spec.md) | Cierre de sesión con confirmación | Revisión de la sustentación | Implementada |
| [002](002-tipo-de-usuario/spec.md) | Tipo de usuario para todos los usuarios | Revisión de la sustentación | Implementada |
| [003](003-carga-masiva-en-navegador/spec.md) | Carga masiva procesada en el navegador | Revisión de la sustentación | Implementada |
| [004](004-limite-de-solicitudes/spec.md) | Límite de solicitudes (rate limiting) | Revisión de la sustentación | Implementada |
| [005](005-sesiones-huerfanas/spec.md) | Recuperar el acceso con una sesión abierta | Incidente en la sustentación | Implementada |
| [006](006-confirmaciones-crud-usuarios/spec.md) | Confirmaciones en el CRUD de usuarios | Revisión de la sustentación | Implementada |
| [007](007-activacion-sin-contrasenas-en-csv/spec.md) | Carga masiva sin contraseñas: activación por enlace | Revisión de seguridad de la spec 003 | Implementada |
