-- Esquema completo de la base de datos (PostgreSQL 14+).
-- Generado desde las migraciones con: php artisan migrate --pretend
-- Uso: psql -U postgres -d viamatica_prueba -f database/sql/esquema.sql
-- La forma recomendada sigue siendo: php artisan migrate --seed


-- 0001_01_01_000000_create_users_table
create table "users" ("id" bigserial not null primary key, "name" varchar(255) not null, "email" varchar(255) not null, "email_verified_at" timestamp(0) without time zone null, "password" varchar(255) not null, "remember_token" varchar(100) null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "users" add constraint "users_email_unique" unique ("email");
create table "password_reset_tokens" ("email" varchar(255) not null, "token" varchar(255) not null, "created_at" timestamp(0) without time zone null);
alter table "password_reset_tokens" add primary key ("email");
create table "sessions" ("id" varchar(255) not null, "user_id" bigint null, "ip_address" varchar(45) null, "user_agent" text null, "payload" text not null, "last_activity" integer not null);
alter table "sessions" add primary key ("id");
create index "sessions_user_id_index" on "sessions" ("user_id");
create index "sessions_last_activity_index" on "sessions" ("last_activity");

-- 0001_01_01_000001_create_cache_table
create table "cache" ("key" varchar(255) not null, "value" text not null, "expiration" bigint not null);
alter table "cache" add primary key ("key");
create index "cache_expiration_index" on "cache" ("expiration");
create table "cache_locks" ("key" varchar(255) not null, "owner" varchar(255) not null, "expiration" bigint not null);
alter table "cache_locks" add primary key ("key");
create index "cache_locks_expiration_index" on "cache_locks" ("expiration");

-- 0001_01_01_000002_create_jobs_table
create table "jobs" ("id" bigserial not null primary key, "queue" varchar(255) not null, "payload" text not null, "attempts" smallint not null, "reserved_at" integer null, "available_at" integer not null, "created_at" integer not null);
create index "jobs_queue_index" on "jobs" ("queue");
create table "job_batches" ("id" varchar(255) not null, "name" varchar(255) not null, "total_jobs" integer not null, "pending_jobs" integer not null, "failed_jobs" integer not null, "failed_job_ids" text not null, "options" text null, "cancelled_at" integer null, "created_at" integer not null, "finished_at" integer null);
alter table "job_batches" add primary key ("id");
create table "failed_jobs" ("id" bigserial not null primary key, "uuid" varchar(255) not null, "connection" varchar(255) not null, "queue" varchar(255) not null, "payload" text not null, "exception" text not null, "failed_at" timestamp(0) without time zone not null default CURRENT_TIMESTAMP);
create index "failed_jobs_connection_queue_failed_at_index" on "failed_jobs" ("connection", "queue", "failed_at");
alter table "failed_jobs" add constraint "failed_jobs_uuid_unique" unique ("uuid");

-- 2026_11_27_145122_create_personal_access_tokens_table
create table "personal_access_tokens" ("id" bigserial not null primary key, "tokenable_type" varchar(255) not null, "tokenable_id" bigint not null, "name" text not null, "token" varchar(64) not null, "abilities" text null, "last_used_at" timestamp(0) without time zone null, "expires_at" timestamp(0) without time zone null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
create index "personal_access_tokens_tokenable_type_tokenable_id_index" on "personal_access_tokens" ("tokenable_type", "tokenable_id");
alter table "personal_access_tokens" add constraint "personal_access_tokens_token_unique" unique ("token");
create index "personal_access_tokens_expires_at_index" on "personal_access_tokens" ("expires_at");

-- 2026_11_27_150419_create_personas_table
create table "personas" ("id" bigserial not null primary key, "nombres" varchar(150) not null, "apellidos" varchar(150) not null, "identificacion" char(10) not null, "fecha_nacimiento" date null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null, "deleted_at" timestamp(0) without time zone null);
alter table "personas" add constraint "personas_identificacion_unique" unique ("identificacion");

-- 2026_11_27_150433_create_roles_table
create table "roles" ("id" bigserial not null primary key, "nombre" varchar(50) not null, "descripcion" varchar(255) null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "roles" add constraint "roles_nombre_unique" unique ("nombre");

-- 2026_11_27_150440_create_usuarios_table
create table "usuarios" ("id" bigserial not null primary key, "persona_id" bigint not null, "username" varchar(20) not null, "email" varchar(255) not null, "password" varchar(255) not null, "estado" boolean not null default '1', "intentos_fallidos" smallint not null default '0', "bloqueado_at" timestamp(0) without time zone null, "last_login_at" timestamp(0) without time zone null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null, "deleted_at" timestamp(0) without time zone null);
alter table "usuarios" add constraint "usuarios_persona_id_foreign" foreign key ("persona_id") references "personas" ("id") on delete cascade;
alter table "usuarios" add constraint "usuarios_persona_id_unique" unique ("persona_id");
alter table "usuarios" add constraint "usuarios_username_unique" unique ("username");
alter table "usuarios" add constraint "usuarios_email_unique" unique ("email");

-- 2026_11_27_150447_create_usuario_rol_table
create table "usuario_rol" ("usuario_id" bigint not null, "rol_id" bigint not null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "usuario_rol" add constraint "usuario_rol_usuario_id_foreign" foreign key ("usuario_id") references "usuarios" ("id") on delete cascade;
alter table "usuario_rol" add constraint "usuario_rol_rol_id_foreign" foreign key ("rol_id") references "roles" ("id") on delete cascade;
alter table "usuario_rol" add primary key ("usuario_id", "rol_id");

-- 2026_11_27_150510_create_opciones_table
create table "opciones" ("id" bigserial not null primary key, "nombre" varchar(100) not null, "descripcion" varchar(255) null, "url" varchar(255) null, "icono" varchar(255) null, "parent_id" bigint null, "orden" integer not null default '0', "estado" boolean not null default '1', "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "opciones" add constraint "opciones_parent_id_foreign" foreign key ("parent_id") references "opciones" ("id") on delete set null;

-- 2026_11_27_150520_create_rol_opcion_table
create table "rol_opcion" ("rol_id" bigint not null, "opcion_id" bigint not null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "rol_opcion" add constraint "rol_opcion_rol_id_foreign" foreign key ("rol_id") references "roles" ("id") on delete cascade;
alter table "rol_opcion" add constraint "rol_opcion_opcion_id_foreign" foreign key ("opcion_id") references "opciones" ("id") on delete cascade;
alter table "rol_opcion" add primary key ("rol_id", "opcion_id");

-- 2026_11_27_150548_create_sesiones_table
create table "sesiones" ("id" bigserial not null primary key, "usuario_id" bigint not null, "token_hash" varchar(255) not null, "ip" varchar(45) null, "user_agent" text null, "iniciada_at" timestamp(0) without time zone not null, "ultima_actividad_at" timestamp(0) without time zone null, "expira_at" timestamp(0) without time zone not null, "cerrada_at" timestamp(0) without time zone null, "motivo_cierre" varchar(255) null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "sesiones" add constraint "sesiones_usuario_id_foreign" foreign key ("usuario_id") references "usuarios" ("id") on delete cascade;
alter table "sesiones" add constraint "sesiones_token_hash_unique" unique ("token_hash");
CREATE UNIQUE INDEX sesiones_usuario_activa_unique ON sesiones (usuario_id) WHERE cerrada_at IS NULL;

-- 2026_11_27_150559_create_auditorias_table
create table "auditorias" ("id" bigserial not null primary key, "actor_usuario_id" bigint null, "usuario_afectado_id" bigint null, "accion" varchar(100) not null, "entidad" varchar(100) null, "entidad_id" varchar(100) null, "resultado" varchar(30) not null, "descripcion" text null, "ip" varchar(45) null, "user_agent" text null, "created_at" timestamp(0) without time zone not null default CURRENT_TIMESTAMP);
alter table "auditorias" add constraint "auditorias_actor_usuario_id_foreign" foreign key ("actor_usuario_id") references "usuarios" ("id") on delete set null;
alter table "auditorias" add constraint "auditorias_usuario_afectado_id_foreign" foreign key ("usuario_afectado_id") references "usuarios" ("id") on delete set null;
create index "auditorias_accion_created_at_index" on "auditorias" ("accion", "created_at");
create index "auditorias_actor_usuario_id_created_at_index" on "auditorias" ("actor_usuario_id", "created_at");

-- 2026_11_27_175746_create_recuperaciones_password_table
create table "recuperaciones_password" ("id" bigserial not null primary key, "usuario_id" bigint not null, "token_hash" varchar(64) not null, "expira_at" timestamp(0) without time zone not null, "usado_at" timestamp(0) without time zone null, "created_at" timestamp(0) without time zone null, "updated_at" timestamp(0) without time zone null);
alter table "recuperaciones_password" add constraint "recuperaciones_password_usuario_id_foreign" foreign key ("usuario_id") references "usuarios" ("id") on delete cascade;
create index "recuperaciones_password_usuario_id_expira_at_index" on "recuperaciones_password" ("usuario_id", "expira_at");
alter table "recuperaciones_password" add constraint "recuperaciones_password_token_hash_unique" unique ("token_hash");

-- 2026_11_28_090000_crear_indices_y_funcion_dashboard
CREATE EXTENSION IF NOT EXISTS pg_trgm;
CREATE INDEX IF NOT EXISTS usuarios_username_trgm_idx ON usuarios USING gin (username gin_trgm_ops);
CREATE INDEX IF NOT EXISTS usuarios_email_trgm_idx ON usuarios USING gin (email gin_trgm_ops);
CREATE INDEX IF NOT EXISTS personas_nombres_trgm_idx ON personas USING gin (nombres gin_trgm_ops);
CREATE INDEX IF NOT EXISTS personas_apellidos_trgm_idx ON personas USING gin (apellidos gin_trgm_ops);
CREATE INDEX IF NOT EXISTS auditorias_afectado_accion_fecha_idx ON auditorias (usuario_afectado_id, accion, created_at DESC);
CREATE INDEX IF NOT EXISTS sesiones_usuario_iniciada_idx ON sesiones (usuario_id, iniciada_at DESC);
CREATE INDEX IF NOT EXISTS usuarios_bloqueados_idx ON usuarios (bloqueado_at) WHERE bloqueado_at IS NOT NULL;
CREATE INDEX IF NOT EXISTS opciones_parent_orden_idx ON opciones (parent_id, orden);
ALTER TABLE personas ADD CONSTRAINT personas_identificacion_formato_chk CHECK (identificacion ~ '^[0-9]{10}$');
ALTER TABLE usuarios ADD CONSTRAINT usuarios_intentos_chk CHECK (intentos_fallidos >= 0);
CREATE OR REPLACE FUNCTION fn_indicadores_dashboard(p_ahora timestamp)
RETURNS json
LANGUAGE sql
STABLE
AS $$
    SELECT json_build_object(
        'cuentas', (
            SELECT json_build_object(
                'total', count(*),
                'activas', count(*) FILTER (WHERE estado AND bloqueado_at IS NULL),
                'inactivas', count(*) FILTER (WHERE NOT estado),
                'bloqueadas', count(*) FILTER (WHERE bloqueado_at IS NOT NULL)
            )
            FROM usuarios
            WHERE deleted_at IS NULL
        ),
        'sesiones', (
            SELECT json_build_object(
                'activas', count(*) FILTER (WHERE cerrada_at IS NULL AND expira_at > p_ahora),
                'hoy', count(*) FILTER (WHERE iniciada_at >= p_ahora::date),
                'ultimos_7_dias', count(*) FILTER (WHERE iniciada_at >= p_ahora::date - 6)
            )
            FROM sesiones
        ),
        'intentos_fallidos', (
            SELECT json_build_object(
                'hoy', count(*) FILTER (WHERE created_at >= p_ahora::date),
                'ultimos_7_dias', count(*) FILTER (WHERE created_at >= p_ahora::date - 6)
            )
            FROM auditorias
            WHERE accion = 'LOGIN_FALLIDO'
        ),
        'actividad_7_dias', (
            SELECT coalesce(json_agg(json_build_object(
                'fecha', to_char(d.dia, 'YYYY-MM-DD'),
                'sesiones', (SELECT count(*) FROM sesiones s
                             WHERE s.iniciada_at >= d.dia AND s.iniciada_at < d.dia + 1),
                'intentos_fallidos', (SELECT count(*) FROM auditorias a
                                      WHERE a.accion = 'LOGIN_FALLIDO'
                                        AND a.created_at >= d.dia AND a.created_at < d.dia + 1)
            ) ORDER BY d.dia), '[]'::json)
            FROM (
                SELECT g::date AS dia
                FROM generate_series(p_ahora::date - 6, p_ahora::date, interval '1 day') AS g
            ) AS d
        )
    );
$$;
