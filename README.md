# Gestión y autenticación de usuarios

API REST en **Laravel 13 + PostgreSQL** y frontend en **React 19 + Vite** para administrar personas y usuarios con autenticación, sesión única, bloqueo por intentos fallidos, recuperación de contraseña, auditoría, menú por rol, dashboard y carga masiva CSV.

## Contenido

1. [Requisitos](#1-requisitos)
2. [Instalación rápida](#2-instalación-rápida)
3. [Credenciales de prueba](#3-credenciales-de-prueba)
4. [Pruebas automatizadas](#4-pruebas-automatizadas)
5. [Arquitectura](#5-arquitectura)
6. [API](#6-api)
7. [Seguridad y concurrencia](#7-seguridad-y-concurrencia)
8. [Base de datos y rendimiento](#8-base-de-datos-y-rendimiento)
9. [Carga masiva](#9-carga-masiva)
10. [Frontend](#10-frontend)
11. [Linux: instalación, permisos, migraciones y logs](#11-linux-instalación-permisos-migraciones-y-logs)
12. [Migración a otro motor](#12-migración-a-otro-motor)
13. [Decisiones, riesgos, limitaciones y pendientes](#13-decisiones-riesgos-limitaciones-y-pendientes)

---

## 1. Requisitos

| Herramienta | Versión |
|---|---|
| PHP | 8.3 o superior, con `pdo_pgsql`, `mbstring`, `xml`, `curl`, `zip` |
| Composer | 2.x |
| PostgreSQL | 14 o superior, con la extensión `pg_trgm` (incluida en `postgresql-contrib`) |
| Node.js | 20 o superior |

## 2. Instalación rápida

```bash
# Backend
cp .env.example .env              # ajustar DB_PASSWORD
composer install
php artisan key:generate

# Crear las bases (desarrollo y pruebas)
createdb -U postgres viamatica_prueba
createdb -U postgres viamatica_prueba_test

php artisan migrate --seed
php artisan serve                 # http://localhost:8000

# Frontend (otra terminal)
cd frontend
cp .env.example .env
npm install
npm run dev                       # http://localhost:5173
```

En desarrollo, Vite redirige `/api` hacia Laravel (`frontend/vite.config.js`), por lo que no hace falta configurar CORS.

Los correos de recuperación usan `MAIL_MAILER=log`: el enlace aparece en `storage/logs/laravel.log`.

**Script SQL alternativo:** `database/sql/esquema.sql` contiene todo el esquema (tablas, restricciones, índices y la función almacenada), generado desde las migraciones.

## 3. Credenciales de prueba

Las crea `php artisan db:seed`. Todas usan la contraseña **`Prueba#2026`**.

| Usuario | Correo | Rol | Estado |
|---|---|---|---|
| `Admin2026` | aprincipalv@mail.com | Administrador | Activo |
| `JuanP2026` | jpiguavel@mail.com | Usuario | Activo |
| `MariaL2026` | mlopezt@mail.com | Usuario | Activo |
| `CarlosV2026` | cveram@mail.com | Usuario | Activo |
| `AnaZ2026` | azambranor@mail.com | Usuario | Activo |
| `PedroC2026` | pcedenob@mail.com | Usuario | **Bloqueado** (para probar el desbloqueo) |

Se puede iniciar sesión con el usuario o con el correo.

## 4. Pruebas automatizadas

```bash
php artisan test
```

Hay 57 pruebas de integración que usan PostgreSQL real (`viamatica_prueba_test`, ver `phpunit.xml`) con `RefreshDatabase`. Cubren:

| Archivo | Casos |
|---|---|
| `AuthenticationTest` | Login por usuario o correo, credenciales inválidas, **bloqueo al tercer intento** |
| `SesionActivaTest` | **Sesión única**, rechazo de un segundo login, expiración |
| `AdminUnlockTest` | Desbloqueo solo por administrador, 404 |
| `PermisosTest` | **Permisos por rol y propietario**, admin no modifica a otro admin, campos prohibidos al usuario común, revocación de sesiones, auditoría sin secretos |
| `UsuarioTest` | CRUD, paginación, ordenamiento, lista blanca de columnas |
| `RegistroTest` | Validaciones, **duplicidad** de identificación y username, generación del correo |
| `RecuperacionPasswordTest` | Token de un solo uso, vencimiento, no enumeración, revocación de sesiones |
| `ImportacionTest` | Errores por fila, sufijo numérico en el correo, **reproceso sin duplicados** |
| `MenuDashboardTest` | Menú por rol, bienvenida, indicadores calculados con la función almacenada |

Ejecutar una sola clase: `php artisan test --filter=PermisosTest`.

### Prueba de concurrencia real

PHPUnit ejecuta las solicitudes una tras otra, así que la concurrencia se verifica contra el servidor en ejecución con `scripts/probar_concurrencia.sh`. El script lanza N solicitudes **en paralelo**:

1. **N registros con el mismo nombre** a la vez: todos deben recibir correos distintos (`jperezg`, `jperezg1`, …).
2. **N logins del mismo usuario** a la vez: exactamente uno recibe `200` y el resto `409`.

```bash
# El servidor debe atender solicitudes en paralelo (php artisan serve sin workers atiende de a una)
PHP_CLI_SERVER_WORKERS=8 php artisan serve

# En otra terminal
bash scripts/probar_concurrencia.sh http://localhost:8000/api 5
```

Salida esperada:
```
1) 5 registros simultaneos de 'Jose Perez Gomez'
   Codigos HTTP:  5 201
   Correos: jperezg1@mail.com jperezg2@mail.com jperezg3@mail.com jperezg4@mail.com jperezg5@mail.com
   OK: 5 correos creados, todos distintos.

2) 5 logins simultaneos del usuario Conc108211A
   Codigos HTTP:  1 200  4 409
   OK: solo un inicio de sesion fue aceptado; el resto recibio 409.
```

Para entender por qué funciona, ver [Seguridad y concurrencia](#7-seguridad-y-concurrencia): advisory lock más índice único para el correo, y `FOR UPDATE` más índice único parcial para la sesión.

## 5. Arquitectura

Es **MVC con capa de servicios**. Se descartó DDD porque el dominio es pequeño (personas, usuarios, sesiones y roles): agregar agregados, repositorios e interfaces sumaría indirección sin aportar reglas que proteger.

```
HTTP            Controllers         Solo reciben la request y devuelven JSON
                FormRequests        Validación centralizada (app/Http/Requests)
                Policies            Autorización por rol y propietario (UsuarioPolicy)
                Resources           Contrato de salida (sin password ni tokens)
                Middleware          auth:sanctum, sesion.activa, admin, throttle
Negocio         Services            Reglas, transacciones y auditoría (app/Services)
Persistencia    Eloquent + Query Builder (consultas parametrizadas)
                Migraciones, índices, CHECK, función almacenada
```

- **Validación centralizada:** las reglas de negocio están una sola vez en `ReglasPersonaUsuario` y las reutilizan el registro, la creación, la edición, la importación y el restablecimiento.
- **Errores consistentes:** todas las respuestas de error tienen la forma `{ "message": "..." }`, y los 422 agregan `errors` por campo. Están configuradas en `bootstrap/app.php`: 401, 403, 404, 409 por duplicado concurrente, 422 y 429.
- **Transacciones** en creación, edición, eliminación, login, logout, desbloqueo y recuperación.
- **Eliminación lógica** (`SoftDeletes`) de usuarios y personas.

## 6. API

Todas las rutas usan el prefijo `/api`. Las rutas autenticadas requieren `Authorization: Bearer <token>`.

| Método | Ruta | Acceso | Descripción |
|---|---|---|---|
| POST | `/login` | Público (throttle) | Login por usuario o correo |
| POST | `/registro` | Público (throttle) | Registro de persona y usuario |
| POST | `/recuperar-password` | Público (throttle) | Envía el enlace (respuesta idéntica exista o no la cuenta) |
| POST | `/restablecer-password` | Público (throttle) | Restablece la contraseña con el token |
| POST | `/logout` | Autenticado | Cierra la sesión actual |
| GET | `/perfil` | Autenticado | Datos de bienvenida: usuario, última sesión e intentos fallidos |
| GET | `/menu` | Autenticado | Menú según los roles (desde la BD) |
| GET | `/usuarios` | Admin | Listado con `buscar`, `estado`, `rol`, `ordenar_por`, `direccion`, `page`, `per_page` |
| POST | `/usuarios` | Admin | Crear usuario común |
| GET | `/usuarios/{id}` | Admin o propietario | Detalle |
| PUT | `/usuarios/{id}` | Admin (no a otro admin) o propietario (campos limitados) | Editar |
| DELETE | `/usuarios/{id}` | Admin (no a otro admin ni a sí mismo) | Eliminación lógica |
| POST | `/usuarios/{id}/desbloquear` | Admin | Desbloqueo |
| POST | `/usuarios/importar` | Admin | Carga masiva CSV |
| GET | `/dashboard` | Admin | Indicadores |

Códigos de login: `200` correcto, `401` credenciales incorrectas, `403` cuenta desactivada, `409` ya existe una sesión activa, `423` cuenta bloqueada, `429` demasiados intentos.

## 7. Seguridad y concurrencia

| Requisito | Implementación |
|---|---|
| Correo único ante concurrencia | `pg_advisory_xact_lock(hashtext(base))` dentro de la transacción serializa a quienes generan el mismo correo base. El índice único `usuarios.email` es la última barrera, y una violación responde `409`. |
| Sesión única con inicios simultáneos | `SELECT … FOR UPDATE` sobre el usuario más un **índice único parcial** `sesiones(usuario_id) WHERE cerrada_at IS NULL`. Aunque dos logins pasen la validación a la vez, la BD solo admite una sesión abierta. |
| Bloqueo al tercer intento | El contador se incrementa con la fila bloqueada (`FOR UPDATE`), así dos intentos simultáneos no se pierden. Al llegar a 3 se registra `bloqueado_at`. |
| Desbloqueo | Solo por un administrador (`UsuarioPolicy::desbloquear`) y queda auditado. |
| Expiración y revocación | Las sesiones vencen a las 8 horas (`expira_at`). El middleware `sesion.activa` valida cada request. Se revocan al cerrar sesión, recuperar la contraseña, cambiarla, desactivar la cuenta o eliminarla. |
| Recuperación | Token aleatorio de 64 caracteres. **Solo se guarda su SHA-256**. Vence a los 15 minutos y es de un solo uso; al pedir uno nuevo se invalidan los anteriores. |
| No enumeración | `/recuperar-password` responde lo mismo exista o no el correo, y el login responde "Credenciales incorrectas" tanto para un usuario inexistente como para una contraseña errónea. |
| Contraseñas | Se almacenan con hash bcrypt (cast `hashed`). `UsuarioResource` nunca expone `password`. |
| Autorización en el servidor | `UsuarioPolicy`, las FormRequests con `prohibitedIf` para los campos que el usuario común no puede tocar, y el middleware `admin`. El frontend solo oculta botones. |
| Auditoría sin secretos | `AuditoriaService` registra la acción, el actor, el afectado, el resultado, la IP y la fecha. De los cambios guarda solo los **nombres** de los campos y enmascara `password(***)`. |
| Fuerza bruta | Rate limit por login + IP (10/min) y por IP (30/min). Recuperación: 5/min. |
| Inyección SQL | Consultas parametrizadas. `ordenar_por` usa una lista blanca. |

## 8. Base de datos y rendimiento

Diagrama de tablas: `personas`, `usuarios` (con `persona_id` único: una persona tiene una sola cuenta), `roles`, `usuario_rol`, `opciones` (menú jerárquico), `rol_opcion`, `sesiones`, `auditorias` y `recuperaciones_password`.

- **Restricciones:**
  - únicos en `identificacion`, `username`, `email` y `persona_id`;
  - el índice único parcial de sesión activa;
  - `CHECK (identificacion ~ '^[0-9]{10}$')`;
  - `CHECK (intentos_fallidos >= 0)`;
  - las llaves foráneas.
- **Función almacenada:** `fn_indicadores_dashboard(p_ahora timestamp) RETURNS json` calcula en una sola llamada todos los indicadores del dashboard. Recibe la hora desde PHP para no depender de la zona horaria del servidor de BD.
- **N+1:** el listado usa `with(['persona','roles'])`, que resuelve todo en 3 consultas fijas sin importar el tamaño de la página. El menú usa `with('hijos')`.
- **Paginación, filtros y ordenamiento** se hacen en el servidor.

### Justificación de índice con plan de ejecución

La búsqueda del listado usa `ILIKE '%texto%'`, y un índice B-Tree no sirve para comodines al inicio. Por eso se creó un índice **GIN con `pg_trgm`** sobre `username`, `email`, `nombres` y `apellidos`.

La medición se hizo con 50 000 usuarios. Script reproducible: `database/sql/explain_busqueda.sql`, que se ejecuta dentro de una transacción y se revierte.

```sql
SELECT * FROM usuarios
WHERE deleted_at IS NULL AND (username ILIKE '%piguave%' OR email ILIKE '%piguave%')
ORDER BY id DESC LIMIT 10;
```

Sin índice:
```
Seq Scan on usuarios  (cost=0.00..1417.01 rows=10) (actual time=481.055..481.056 rows=1)
  Rows Removed by Filter: 50000
Execution Time: 481.101 ms
```

Con índice trigram:
```
Bitmap Heap Scan on usuarios  (cost=96.08..132.56 rows=10) (actual time=2.067..2.069 rows=1)
  ->  BitmapOr
        ->  Bitmap Index Scan on usuarios_username_trgm_idx
        ->  Bitmap Index Scan on usuarios_email_trgm_idx
Execution Time: 4.326 ms
```

El costo estimado bajó de 1417 a 132 y el tiempo de 481 ms a 4 ms.

**Hallazgo:** con un término muy frecuente (por ejemplo `12345`, presente en miles de filas generadas) PostgreSQL **elige el Seq Scan aun teniendo el índice**, porque leer toda la tabla le resulta más barato que recorrer muchas entradas del índice. Es el comportamiento correcto del planificador: el índice beneficia a las búsquedas selectivas, que son el caso normal en un buscador de usuarios.

Otros índices y su consulta:

| Índice | Consulta que atiende |
|---|---|
| `auditorias (usuario_afectado_id, accion, created_at DESC)` | Intentos fallidos del usuario en la bienvenida |
| `sesiones (usuario_id, iniciada_at DESC)` | Última sesión del usuario |
| `usuarios (bloqueado_at) WHERE bloqueado_at IS NOT NULL` | Filtro "bloqueados" (índice parcial y pequeño) |
| `opciones (parent_id, orden)` | Construcción del menú |

## 9. Carga masiva

Solo para el administrador: `POST /api/usuarios/importar` (multipart, campo `archivo`). Hay un archivo de ejemplo en `docs/usuarios_ejemplo.csv`.

- Columnas: `nombres, apellidos, identificacion, fecha_nacimiento, username, password`. Acepta `,` o `;`, admite BOM UTF-8 y procesa hasta 1000 filas.
- Cada fila se valida con **las mismas reglas** que la creación manual, y los errores se reportan **por número de línea**.

**Estrategia de persistencia:**
1. Cada fila válida se guarda en **su propia transacción** reutilizando `UsuarioService::crear`, que genera el correo con bloqueo, asigna el rol y registra la auditoría. Un error en una fila no revierte las demás.
2. **Idempotencia:** si la identificación o el username ya existen (incluidos los eliminados lógicamente), la fila se marca `DUPLICADO` y no se inserta. Reprocesar el mismo archivo no crea registros repetidos.
3. Los duplicados dentro del mismo archivo también se detectan.
4. Los índices únicos de la BD garantizan la unicidad si dos importaciones corren en paralelo.
5. Se registra un evento de auditoría `IMPORTACION_USUARIOS` con el resumen.

## 10. Frontend

`frontend/` usa React 19, React Router 7 y Vite, con JavaScript y CSS propio, sin librerías de UI.

```
src/
  api/          Cliente HTTP único: token, errores normalizados, aviso de sesión expirada
  services/     Una función por endpoint (authService, usuariosService, …)
  hooks/        Lógica de estado reutilizable (useUsuarios, useAsync, useDebounce)
  context/      Sesión global y menú (AuthContext)
  components/   UI reutilizable (Field, Modal, Pagination, Alert, …) y rutas protegidas
  pages/        Vistas
```

| Vista | Rol | Detalle |
|---|---|---|
| Login | Público | Validación, mensajes por código (401/409/423/429) y aviso de sesión expirada |
| Recuperar / Restablecer | Público | Requisitos de la contraseña en vivo, enlace inválido o vencido |
| Bienvenida | Todos | Datos, última sesión e intentos fallidos |
| Mi cuenta | Todos | Edición de los campos permitidos |
| Usuarios | Admin | CRUD, búsqueda con debounce, filtros por estado y rol, orden por columna, paginación. Los otros administradores aparecen como "Protegido" |
| Carga masiva | Admin | Arrastrar y soltar, plantilla descargable, resultado por fila |
| Dashboard | Admin | Indicadores y actividad de 7 días calculados en el servidor |

- **El menú se carga desde `GET /api/menu`** según el rol.
- **Sesión expirada:** se cierra sola al llegar `expires_at`, y además cualquier `401` del API cierra la sesión local y vuelve al login con el motivo.
- **Estados:** carga, error, vacío y "sin resultados" en cada vista.
- **Accesibilidad:**
  - HTML semántico;
  - `label` en todos los campos, con `aria-invalid` y `aria-describedby`;
  - modales con `<dialog>` nativo;
  - `aria-sort` en las columnas ordenables;
  - enlace "Saltar al contenido";
  - foco visible;
  - tabla equivalente (oculta) en los gráficos;
  - `prefers-reduced-motion`.
- **Responsive:** el menú lateral se vuelve un panel en móvil y las tablas se muestran como tarjetas. Tiene modo oscuro automático.

Build de producción: `cd frontend && npm run build` (salida en `frontend/dist`).

## 11. Linux: instalación, permisos, migraciones y logs

Ejemplo para Ubuntu 22.04/24.04 con Nginx y PHP-FPM.

```bash
# Paquetes
sudo apt update
sudo apt install -y php8.3-fpm php8.3-pgsql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip \
                    postgresql postgresql-contrib nginx unzip git
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer

# Base de datos
sudo -u postgres psql -c "ALTER USER postgres PASSWORD 'cambiar';"
sudo -u postgres createdb viamatica_prueba

# Código
cd /var/www && sudo git clone <repo> viamatica && cd viamatica
cp .env.example .env && nano .env        # APP_ENV=production, APP_DEBUG=false, DB_*
composer install --no-dev --optimize-autoloader
php artisan key:generate
```

**Permisos:** el usuario del servidor web solo necesita escribir en `storage` y `bootstrap/cache`.
```bash
sudo chown -R $USER:www-data /var/www/viamatica
sudo find /var/www/viamatica -type f -exec chmod 644 {} \;
sudo find /var/www/viamatica -type d -exec chmod 755 {} \;
sudo chmod -R 775 storage bootstrap/cache
chmod 600 .env
```

**Migraciones:**
```bash
php artisan migrate --force              # producción
php artisan db:seed --force              # datos iniciales (roles, menú, usuarios de prueba)
php artisan migrate:status               # estado
php artisan migrate:rollback --step=1    # revertir la última
php artisan config:cache && php artisan route:cache
```

**Diagnóstico de logs:**
```bash
tail -f storage/logs/laravel.log                         # log de la aplicación
grep -n "ERROR" storage/logs/laravel.log | tail -20      # últimos errores
php artisan pail --filter="SQLSTATE"                     # logs en vivo filtrados
sudo tail -f /var/log/nginx/error.log                    # errores de Nginx (502, permisos)
sudo journalctl -u php8.3-fpm -n 100 --no-pager          # PHP-FPM
sudo tail -f /var/log/postgresql/postgresql-*-main.log   # PostgreSQL (bloqueos, conexiones)
```

Causas frecuentes:
- `Permission denied` en `storage/`: revisar el propietario y el grupo `www-data`.
- `could not find driver`: falta `php8.3-pgsql`.
- `function gin_trgm_ops does not exist`: falta `postgresql-contrib`.

## 12. Migración a otro motor

| Tema | PostgreSQL (actual) | MySQL 8 | SQL Server |
|---|---|---|---|
| Búsqueda sin mayúsculas | `ILIKE` | `LIKE` con collation `utf8mb4_0900_ai_ci` | `LIKE` con collation `*_CI_AI` |
| Índice de búsqueda | GIN `pg_trgm` | `FULLTEXT` con parser `ngram` | Full-Text Index |
| Bloqueo del correo | `pg_advisory_xact_lock` | `GET_LOCK()` / `RELEASE_LOCK()` | `sp_getapplock` |
| Sesión única | Índice único parcial | Columna generada `IF(cerrada_at IS NULL, usuario_id, NULL)` con índice único | Índice filtrado (`WHERE cerrada_at IS NULL`) |
| Función del dashboard | `RETURNS json`, `json_build_object`, `FILTER` | `JSON_OBJECT`, `SUM(CASE WHEN …)` | `FOR JSON PATH`, `SUM(CASE WHEN …)` |
| Serie de días | `generate_series` | CTE recursiva | CTE recursiva o tabla de números |
| CHECK de identificación | `~ '^[0-9]{10}$'` | `REGEXP_LIKE` (8.0.16+) | `NOT LIKE '%[^0-9]%' AND LEN(...) = 10` |
| Tipos | `boolean`, `bigserial`, `timestamp` | `tinyint(1)`, `AUTO_INCREMENT`, `datetime` | `bit`, `IDENTITY`, `datetime2` |

Estrategia:
1. Las migraciones de Laravel (Schema Builder) ya son portables.
2. Lo específico de PostgreSQL está aislado en `ILIKE` de `UsuarioService`, en `GeneradorCorreoService` y en las migraciones con `DB::statement`. Se resuelve con un `match (DB::getDriverName())` en esos puntos.
3. La detección de duplicados ya es independiente del motor: usa `UniqueConstraintViolationException`.

## 13. Decisiones, riesgos, limitaciones y pendientes

**Decisiones**
- **Tokens de Sanctum en lugar de cookies de sesión:** encajan con una API REST consumida por un SPA y facilitan contar y revocar sesiones por usuario en la tabla `sesiones`.
- **Mensajes de login 423/403/409:** el PDF pide "devolver un mensaje adecuado". Se informa la causa una vez que la contraseña ya fue evaluada; un usuario inexistente siempre recibe 401.
- **El correo no cambia al editar nombres:** es el identificador de acceso, y cambiarlo dejaría al usuario sin poder entrar.
- **Una sola sesión activa:** se rechaza el segundo login (409) en vez de cerrar la sesión anterior, para que un tercero con la contraseña no expulse al dueño.

**Riesgos**
- **Bloqueo malicioso:** cualquiera que conozca un username puede bloquear la cuenta con 3 intentos. Se mitiga con el rate limit y el desbloqueo por administrador; una mejora sería un captcha o un bloqueo temporal progresivo.
- **El mensaje 423 revela que la cuenta existe y está bloqueada.** Es un intercambio aceptado entre usabilidad y enumeración.
- **Token en `sessionStorage`:** es vulnerable si hubiera XSS. Una alternativa es Sanctum en modo SPA con cookies `HttpOnly` (requiere el mismo dominio).
- **Contraseñas en el CSV:** viajan en texto plano dentro del archivo. Lo recomendable es generarlas aleatoriamente y forzar la recuperación en el primer ingreso.
- **Rate limit en caché local:** con varios servidores se debe usar Redis.

**Limitaciones y pendientes**
- La carga masiva acepta **CSV**, no XLSX (el requisito dice "CSV o XLSX"). Se podría agregar XLSX con `phpoffice/phpspreadsheet`.
- La expiración es absoluta (8 h), no por inactividad.
- No hay pruebas automatizadas del frontend (Vitest y Testing Library quedarían como siguiente paso).
- La importación es síncrona. Para archivos grandes convendría una cola (`ShouldQueue`) con el progreso guardado.
- No se incluye despliegue en producción (no era requerido).
