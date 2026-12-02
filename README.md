# Gestión y autenticación de usuarios

Sistema de administración de personas y usuarios con autenticación, sesión única, bloqueo por intentos fallidos, recuperación de contraseña, auditoría, menú por rol, dashboard y carga masiva.

El repositorio contiene **dos proyectos independientes** que se comunican solo por HTTP:

```
.
├── backend/    API REST · Laravel 13 + PostgreSQL     → backend/README.md
├── frontend/   SPA · React 19 + Vite                   → frontend/README.md
├── specs/      Especificaciones (Spec-Driven Development) → specs/README.md
└── docs/       Archivos de ejemplo (CSV para la carga masiva)
```

Cada proyecto tiene sus dependencias, su `.env.example`, su `.gitignore` y su documentación, y puede desplegarse por separado (por ejemplo, el API en un servidor PHP y el frontend en un CDN).

## Inicio rápido

```bash
# Terminal 1: backend (http://localhost:8000)
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

# Terminal 2: frontend (http://localhost:5173)
cd frontend
cp .env.example .env
npm install
npm run dev
```

Credenciales de prueba (contraseña `Prueba#2026`): `Admin2026` (administrador) y `JuanP2026` (usuario común). Detalle completo en [`backend/README.md`](backend/README.md#3-credenciales-de-prueba).

## Pruebas

```bash
cd backend && php artisan test
```

## Metodología

Las funcionalidades nuevas se desarrollan con **Spec-Driven Development**: cada cambio parte de una especificación en [`specs/`](specs/README.md) con requisitos, criterios de aceptación, contrato del API, plan técnico y tareas, y se cierra con pruebas que verifican esos criterios.
