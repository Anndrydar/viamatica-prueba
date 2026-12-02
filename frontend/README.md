# Frontend: gestión de usuarios (React)

Aplicación de una sola página (SPA) en **React 19 + React Router 7 + Vite 8**, con JavaScript y CSS propio, sin librerías de UI. Consume la API del proyecto [`../backend`](../backend/README.md).

## Instalación

Requisitos: Node.js 20 o superior y el backend en ejecución.

```bash
cd frontend
cp .env.example .env
npm install
npm run dev          # http://localhost:5173
```

| Variable | Uso |
|---|---|
| `VITE_API_URL` | Desarrollo: destino del proxy de Vite para `/api` (por defecto `http://localhost:8000`) |
| `VITE_API_BASE_URL` | Producción: URL completa del API, por ejemplo `https://api.midominio.com/api`. Vacío = `/api` |

En producción, el dominio donde se publique el frontend debe estar en `FRONTEND_URL` del backend; si no, el navegador bloquea las llamadas por CORS.

Pruebas (Vitest + Testing Library): `npm test`. Cubren el intérprete CSV, la validación de la carga masiva (`src/utils/*.test.js`) y el flujo del asistente montado dentro de `StrictMode` (`src/hooks/useImportacion.test.jsx`).

Build de producción: `npm run build` (salida en `dist/`, archivos estáticos listos para cualquier servidor web o CDN).

## Estructura

```
src/
  api/          Cliente HTTP único: URL base, token, errores normalizados, aviso de sesión expirada
  services/     Una función por endpoint, agrupadas por recurso (authService, usuariosService, …)
  hooks/        Lógica de estado reutilizable (useUsuarios, useAsync, useDebounce)
  context/      Sesión global y menú (AuthContext)
  components/   UI reutilizable (Field, Modal, Pagination, Alert, …) y rutas protegidas
  pages/        Vistas
  utils/        Validaciones y formateo
```

Cada capa solo habla con la de abajo: `pages → hooks/context → services → api/client → backend`. Una página nunca llama a `fetch` directamente.

## Vistas

| Vista | Rol | Detalle |
|---|---|---|
| Login | Público | Validación, mensajes por código (401/409/423/429) y aviso de sesión expirada |
| Recuperar / Restablecer | Público | Requisitos de la contraseña en vivo, enlace inválido o vencido |
| Bienvenida | Todos | Datos, última sesión e intentos fallidos |
| Mi cuenta | Todos | Edición de los campos permitidos |
| Usuarios | Admin | CRUD, búsqueda con debounce, filtros por estado y rol, orden por columna, paginación. Los otros administradores aparecen como "Protegido" |
| Carga masiva | Admin | Asistente de 3 pasos: el CSV se lee en el navegador, se revisan los errores antes de enviar, envío por lotes con progreso y descarga de las filas no creadas |
| Dashboard | Admin | Indicadores y actividad de 7 días calculados en el servidor |

- **El menú se carga desde `GET /api/menu`** según el rol.
- **Sesión expirada:** se cierra sola al llegar `expires_at`, y además cualquier `401` del API cierra la sesión local y vuelve al login con el motivo.
- **Estados:** carga, error, vacío y "sin resultados" en cada vista.
- **Accesibilidad:** HTML semántico; `label` en todos los campos, con `aria-invalid` y `aria-describedby`; modales con `<dialog>` nativo; `aria-sort` en las columnas ordenables; enlace "Saltar al contenido"; foco visible; tabla equivalente (oculta) en los gráficos; `prefers-reduced-motion`.
- **Responsive:** el menú lateral se vuelve un panel en móvil y las tablas se muestran como tarjetas. Tiene modo oscuro automático.
