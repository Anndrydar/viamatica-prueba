-- Evidencia del indice trigram para la busqueda del listado de usuarios.
-- Ejecutar sobre una BD de pruebas: todo ocurre dentro de una transaccion
-- que se revierte al final.
--   psql -U postgres -d viamatica_prueba_test -f database/sql/explain_busqueda.sql

BEGIN;

INSERT INTO personas (nombres, apellidos, identificacion, created_at, updated_at)
SELECT 'Nombre' || i, 'Apellido' || i || ' Segundo', lpad(i::text, 10, '0'), now(), now()
FROM generate_series(1, 50000) AS i;

INSERT INTO usuarios (persona_id, username, email, password, created_at, updated_at)
SELECT p.id, 'User' || p.id || 'X', 'u' || p.id || 'apellido@mail.com', 'x', now(), now()
FROM personas p;

INSERT INTO personas (nombres, apellidos, identificacion, created_at, updated_at)
VALUES ('Juan', 'Piguave Loor', '1203574901', now(), now());

INSERT INTO usuarios (persona_id, username, email, password, created_at, updated_at)
SELECT id, 'JuanP2026', 'jpiguavel@mail.com', 'x', now(), now()
FROM personas WHERE identificacion = '1203574901';

ANALYZE usuarios;
SELECT gin_clean_pending_list('usuarios_username_trgm_idx');
SELECT gin_clean_pending_list('usuarios_email_trgm_idx');

-- 1) Con indice GIN trigram
EXPLAIN ANALYZE
SELECT * FROM usuarios
WHERE deleted_at IS NULL
  AND (username ILIKE '%piguave%' OR email ILIKE '%piguave%')
ORDER BY id DESC
LIMIT 10;

-- 2) Sin indice
DROP INDEX usuarios_username_trgm_idx;
DROP INDEX usuarios_email_trgm_idx;

EXPLAIN ANALYZE
SELECT * FROM usuarios
WHERE deleted_at IS NULL
  AND (username ILIKE '%piguave%' OR email ILIKE '%piguave%')
ORDER BY id DESC
LIMIT 10;

ROLLBACK;
