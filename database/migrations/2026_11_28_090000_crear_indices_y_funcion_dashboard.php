<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Indices de rendimiento y funcion almacenada para el dashboard (PostgreSQL).
 *
 * Justificacion de indices (ver README, seccion "Plan de ejecucion"):
 * - personas/usuarios trigram (GIN): la busqueda del listado usa ILIKE '%texto%',
 *   que no puede usar un B-Tree. Con pg_trgm el plan pasa de Seq Scan a
 *   Bitmap Index Scan.
 * - auditorias (usuario_afectado_id, accion, created_at): intentos fallidos
 *   de un usuario en la bienvenida y conteos del dashboard.
 * - sesiones (usuario_id, iniciada_at): ultima sesion del usuario.
 * - usuarios bloqueados: indice parcial, solo indexa las pocas filas bloqueadas.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        DB::statement('CREATE INDEX IF NOT EXISTS usuarios_username_trgm_idx ON usuarios USING gin (username gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS usuarios_email_trgm_idx ON usuarios USING gin (email gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS personas_nombres_trgm_idx ON personas USING gin (nombres gin_trgm_ops)');
        DB::statement('CREATE INDEX IF NOT EXISTS personas_apellidos_trgm_idx ON personas USING gin (apellidos gin_trgm_ops)');

        DB::statement('CREATE INDEX IF NOT EXISTS auditorias_afectado_accion_fecha_idx ON auditorias (usuario_afectado_id, accion, created_at DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS sesiones_usuario_iniciada_idx ON sesiones (usuario_id, iniciada_at DESC)');
        DB::statement('CREATE INDEX IF NOT EXISTS usuarios_bloqueados_idx ON usuarios (bloqueado_at) WHERE bloqueado_at IS NOT NULL');
        DB::statement('CREATE INDEX IF NOT EXISTS opciones_parent_orden_idx ON opciones (parent_id, orden)');

        // Integridad a nivel de BD (ademas de la validacion de Laravel).
        DB::statement("ALTER TABLE personas ADD CONSTRAINT personas_identificacion_formato_chk CHECK (identificacion ~ '^[0-9]{10}$')");
        DB::statement('ALTER TABLE usuarios ADD CONSTRAINT usuarios_intentos_chk CHECK (intentos_fallidos >= 0)');

        DB::unprepared(<<<'SQL'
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
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP FUNCTION IF EXISTS fn_indicadores_dashboard(timestamp)');
        DB::statement('ALTER TABLE usuarios DROP CONSTRAINT IF EXISTS usuarios_intentos_chk');
        DB::statement('ALTER TABLE personas DROP CONSTRAINT IF EXISTS personas_identificacion_formato_chk');

        foreach ([
            'opciones_parent_orden_idx',
            'usuarios_bloqueados_idx',
            'sesiones_usuario_iniciada_idx',
            'auditorias_afectado_accion_fecha_idx',
            'personas_apellidos_trgm_idx',
            'personas_nombres_trgm_idx',
            'usuarios_email_trgm_idx',
            'usuarios_username_trgm_idx',
        ] as $indice) {
            DB::statement("DROP INDEX IF EXISTS {$indice}");
        }
    }
};
