# 004 · Límite de solicitudes (rate limiting)

**Estado:** Implementada · **Origen:** revisión de la sustentación

## Problema

Existen límites en el login, la recuperación, el registro y la importación, pero están fijos en el código, no cubren el resto del API, devuelven un mensaje genérico sin indicar cuánto esperar y no dejan registro cuando alguien los supera.

## Historias de usuario

- Como **responsable de seguridad**, quiero frenar la fuerza bruta y el abuso del API sin afectar el uso normal.
- Como **usuario**, si supero un límite, quiero saber cuánto debo esperar.
- Como **operador**, quiero ajustar los límites sin cambiar código y ver en los logs cuándo se activan.

## Requisitos funcionales

- **RF-1.** Todos los valores se configuran en `config/seguridad.php` y se pueden ajustar con variables de entorno.
- **RF-2.** Límites por tipo de operación:

| Limitador | Clave | Valor por defecto | Motivo |
|---|---|---|---|
| `login` | usuario o correo + IP | 5 por minuto | Fuerza bruta contra una cuenta |
| `login` | IP | 20 por minuto | Un atacante probando muchas cuentas |
| `recuperacion` | correo + IP | 3 cada 15 minutos | Evitar el envío masivo de correos a una persona |
| `recuperacion` | IP | 10 por minuto | Barrido de correos |
| `restablecer` | IP | 10 por minuto | Adivinar tokens de recuperación por fuerza bruta |
| `registro` | IP | 10 por minuto | Creación masiva de cuentas |
| `importacion` | usuario | 20 por minuto | 1000 filas = 5 lotes; deja margen para reintentos |
| `api` | usuario (autenticado) o IP | 120 / 60 por minuto | Límite general del resto del API |

- **RF-3.** La respuesta 429 es JSON e incluye el mensaje "Demasiadas solicitudes. Intenta nuevamente en N segundos.", el campo `retry_after` (segundos) y las cabeceras `Retry-After`, `X-RateLimit-Limit` y `X-RateLimit-Remaining`.
- **RF-4.** Cada vez que se supera un límite se registra un aviso en el log (limitador, IP, ruta) sin datos sensibles.
- **RF-5.** El frontend muestra una cuenta regresiva y deshabilita el botón hasta que pueda reintentarse.
- **RF-6.** Las claves usan hash (no se guarda el correo en texto plano en la caché).

## Criterios de aceptación

- **CA-1.** *Dado* 5 intentos de login de la misma cuenta y la misma IP en un minuto, *cuando* llega el sexto, *entonces* recibe 429 con `retry_after` > 0 y la cabecera `Retry-After`.
- **CA-2.** *Dado* el límite de login alcanzado para una cuenta, *cuando* otra cuenta intenta desde otra IP, *entonces* no se bloquea.
- **CA-3.** *Dado* 3 solicitudes de recuperación del mismo correo, *cuando* llega la cuarta, *entonces* recibe 429.
- **CA-4.** *Dado* un límite superado, *entonces* se escribe un aviso en el log.
- **CA-5.** *Dado* un 429 en el login, *entonces* el frontend muestra los segundos restantes y reactiva el botón al terminar.

## Plan técnico

- `config/seguridad.php` con los valores y `env()`.
- `RateLimitServiceProvider` (proveedor dedicado): limitadores con `Limit::perMinutes()` y una respuesta común que arma el JSON, las cabeceras y el log. `bootstrap/app.php` mantiene un respaldo con el mismo formato.
- `routes/api.php`: `throttle:api` en el grupo general y los limitadores específicos por ruta.
- Frontend: `ApiError.retryAfter`, hook `useCuentaRegresiva`.
- En producción con varios servidores, la caché del limitador debe ser compartida (Redis o base de datos), nunca `file` ni `array`.

## Tareas

- [x] `config/seguridad.php` y variables en `.env.example`.
- [x] Limitadores y respuesta común con log.
- [x] Aplicar `throttle:api` al grupo autenticado.
- [x] Cuenta regresiva en login y recuperación (la importación la incorpora con la spec 003).
- [x] Pruebas CA-1 a CA-4.
