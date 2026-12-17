<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection();

        $identity = $db->selectOne(
            'SELECT current_database() AS base,
                    session_user AS actor,
                    current_user AS efectivo'
        );

        if (
            $db->getDriverName() !== 'pgsql'
            || $db->transactionLevel() < 1
            || $identity->base !== 'siga'
            || $identity->actor !== 'siga_migrator'
            || $identity->efectivo !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        $db->statement('SET LOCAL ROLE siga_owner');
        $db->statement("SET LOCAL lock_timeout = '5s'");

        $db->statement(
            'LOCK TABLE
                system.roles,
                system.permissions,
                system.user_roles,
                system.role_permissions,
                system.academic_role_provisioning_audit
             IN SHARE ROW EXCLUSIVE MODE'
        );

        $permissions = [
            'academico.cadetes.baja' =>
                'Registrar baja academica de cadetes',

            'academico.cadetes.bloquear' =>
                'Bloquear academicamente cadetes',

            'academico.cadetes.suspender' =>
                'Suspender temporalmente cadetes',

            'academico.cadetes.reactivar' =>
                'Reactivar cadetes bloqueados o suspendidos',

            'academico.cadetes.reingreso' =>
                'Registrar reingreso academico de cadetes',
        ];

        $role = $db->table('system.roles')
            ->where('code', 'ROL_ADMIN_ACADEMICO')
            ->first(['id']);

        if ($role === null) {
            throw new RuntimeException(
                'ROL_ACADEMICO_NO_LOCALIZADO'
            );
        }

        // No ampliar roles existentes si cambio su alcance.
        $holders = $db->table('system.user_roles')
            ->where('role_id', $role->id)
            ->pluck('user_id');

        if ($holders->count() !== 1) {
            throw new RuntimeException(
                'IMPACTO_DEL_ROL_REQUIERE_CONCILIACION'
            );
        }

        $holderId = (int) $holders->first();

        $eligible = $db->selectOne(
            "SELECT u.id
             FROM system.users u
             JOIN institutional.persons p
               ON p.id_persona = u.id_persona
             WHERE u.id = ?
               AND u.access_status = 'HABILITADO'
               AND p.estatus = 'ACTIVO'
               AND NOT coalesce(u.access_security_blocked, true)
               AND (
                   u.access_suspended_until IS NULL
                   OR u.access_suspended_until <= CURRENT_TIMESTAMP
               )
               AND (
                   u.access_valid_from IS NULL
                   OR u.access_valid_from <= CURRENT_TIMESTAMP
               )
               AND (
                   u.access_valid_until IS NULL
                   OR u.access_valid_until > CURRENT_TIMESTAMP
               )",
            [$holderId]
        );

        if ($eligible === null) {
            throw new RuntimeException(
                'OPERADOR_ACADEMICO_NO_ELEGIBLE'
            );
        }

        if (
            $db->table('system.permissions')
                ->whereIn('code', array_keys($permissions))
                ->exists()
        ) {
            throw new RuntimeException(
                'PERMISOS_PREEXISTENTES_REQUIEREN_CONCILIACION'
            );
        }

        $db->unprepared(<<<'SQL'
CREATE TABLE institutional.academic_cadet_lifecycle_events (
    id_evento uuid PRIMARY KEY DEFAULT pg_catalog.uuidv7(),

    id_incorporacion uuid NOT NULL
        REFERENCES institutional.academic_incorporations(id_incorporacion)
        ON UPDATE RESTRICT ON DELETE RESTRICT,

    revision bigint NOT NULL CHECK (revision > 0),

    accion varchar(20) NOT NULL
        CHECK (accion IN (
            'BAJA',
            'BLOQUEO',
            'SUSPENSION',
            'REACTIVACION',
            'REINGRESO'
        )),

    estado_anterior varchar(20) NOT NULL
        CHECK (estado_anterior IN (
            'ACTIVO', 'BAJA', 'BLOQUEADO', 'SUSPENDIDO'
        )),

    estado_anterior_efectivo varchar(20) NOT NULL
        CHECK (estado_anterior_efectivo IN (
            'ACTIVO', 'BAJA', 'BLOQUEADO', 'SUSPENDIDO'
        )),

    estado_nuevo varchar(20) NOT NULL
        CHECK (estado_nuevo IN (
            'ACTIVO', 'BAJA', 'BLOQUEADO', 'SUSPENDIDO'
        )),

    suspension_anterior_hasta timestamptz NULL,
    suspension_hasta timestamptz NULL,

    motivo varchar(1000) NOT NULL
        CHECK (
            motivo <> ''
            AND motivo = btrim(motivo)
            AND motivo !~ '[[:cntrl:]]'
        ),

    registrado_por bigint NOT NULL
        REFERENCES system.users(id)
        ON UPDATE RESTRICT ON DELETE RESTRICT,

    registrado_en timestamptz NOT NULL
        CHECK (isfinite(registrado_en)),

    id_actividad bigint NOT NULL UNIQUE
        REFERENCES system.activities(id_actividad)
        ON UPDATE RESTRICT ON DELETE RESTRICT,

    CONSTRAINT academic_cadet_lifecycle_revision_unique
        UNIQUE (id_incorporacion, revision),

    CONSTRAINT academic_cadet_lifecycle_previous_check
        CHECK (
            (
                estado_anterior = 'SUSPENDIDO'
                AND suspension_anterior_hasta IS NOT NULL
                AND isfinite(suspension_anterior_hasta)
                AND estado_anterior_efectivo =
                    CASE
                        WHEN suspension_anterior_hasta <= registrado_en
                        THEN 'ACTIVO'
                        ELSE 'SUSPENDIDO'
                    END
            )
            OR (
                estado_anterior <> 'SUSPENDIDO'
                AND suspension_anterior_hasta IS NULL
                AND estado_anterior_efectivo = estado_anterior
            )
        ),

    CONSTRAINT academic_cadet_lifecycle_suspension_check
        CHECK (
            (
                estado_nuevo = 'SUSPENDIDO'
                AND suspension_hasta IS NOT NULL
                AND isfinite(suspension_hasta)
                AND suspension_hasta > registrado_en
            )
            OR (
                estado_nuevo <> 'SUSPENDIDO'
                AND suspension_hasta IS NULL
            )
        ),

    CONSTRAINT academic_cadet_lifecycle_transition_check
        CHECK (
            (
                accion = 'BAJA'
                AND estado_anterior_efectivo IN (
                    'ACTIVO', 'BLOQUEADO', 'SUSPENDIDO'
                )
                AND estado_nuevo = 'BAJA'
            )
            OR (
                accion = 'BLOQUEO'
                AND estado_anterior_efectivo = 'ACTIVO'
                AND estado_nuevo = 'BLOQUEADO'
            )
            OR (
                accion = 'SUSPENSION'
                AND estado_anterior_efectivo = 'ACTIVO'
                AND estado_nuevo = 'SUSPENDIDO'
            )
            OR (
                accion = 'REACTIVACION'
                AND estado_anterior_efectivo IN (
                    'BLOQUEADO', 'SUSPENDIDO'
                )
                AND estado_nuevo = 'ACTIVO'
            )
            OR (
                accion = 'REINGRESO'
                AND estado_anterior_efectivo = 'BAJA'
                AND estado_nuevo = 'ACTIVO'
            )
        )
);

CREATE FUNCTION institutional.siga_cadet_lifecycle_immutable()
RETURNS trigger
LANGUAGE plpgsql
SET search_path = pg_catalog, pg_temp
AS $function$
BEGIN
    RAISE EXCEPTION 'HISTORIAL_ACADEMICO_INMUTABLE'
        USING ERRCODE = '42501';
END;
$function$;

CREATE TRIGGER academic_cadet_lifecycle_immutable
BEFORE UPDATE OR DELETE OR TRUNCATE
ON institutional.academic_cadet_lifecycle_events
FOR EACH STATEMENT
EXECUTE FUNCTION institutional.siga_cadet_lifecycle_immutable();

REVOKE ALL ON FUNCTION
    institutional.siga_cadet_lifecycle_immutable()
FROM PUBLIC, siga_app;

-- Una incorporacion sin evento conserva su estado inicial ACTIVO.
-- No se crean registros historicos artificiales para los cadetes existentes.

CREATE VIEW institutional.academic_cadet_lifecycle_current AS
SELECT
    i.id_incorporacion,
    coalesce(e.revision, 0::bigint) AS revision,
    coalesce(e.estado_nuevo, 'ACTIVO')::text AS estado_registrado,
    CASE
        WHEN e.estado_nuevo = 'SUSPENDIDO'
         AND e.suspension_hasta <= statement_timestamp()
        THEN 'ACTIVO'
        ELSE coalesce(e.estado_nuevo, 'ACTIVO')
    END::text AS estado_efectivo,
    e.suspension_hasta,
    e.id_evento,
    e.registrado_en
FROM institutional.academic_incorporations i
JOIN institutional.academic_cohorts c
  ON c.id_cohorte = i.id_cohorte
 AND c.tipo = 'G'
LEFT JOIN LATERAL (
    SELECT ev.*
    FROM institutional.academic_cadet_lifecycle_events ev
    WHERE ev.id_incorporacion = i.id_incorporacion
    ORDER BY ev.revision DESC
    LIMIT 1
) e ON true;

CREATE FUNCTION institutional.siga_cadet_lifecycle_transition(
    p_actor bigint,
    p_incorporacion uuid,
    p_revision bigint,
    p_accion text,
    p_motivo text,
    p_suspension_hasta timestamptz
)
RETURNS uuid
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$

DECLARE
    v_permission text;
    v_required text;
    v_now timestamptz;
    v_person_state text;

    v_old institutional.academic_cadet_lifecycle_events%ROWTYPE;

    v_revision bigint := 0;
    v_previous text := 'ACTIVO';
    v_effective text := 'ACTIVO';
    v_previous_until timestamptz;
    v_new text;

    v_event uuid;
    v_audit bigint;
    v_audit_action text;

BEGIN

    IF session_user <> 'siga_app' THEN
        RAISE EXCEPTION 'CONEXION_INSTITUCIONAL_REQUERIDA'
            USING ERRCODE = '42501';
    END IF;

    IF p_actor IS NULL
       OR p_incorporacion IS NULL
       OR p_revision IS NULL
       OR p_revision < 0
       OR p_accion IS NULL
       OR p_motivo IS NULL
       OR p_motivo = ''
       OR p_motivo <> btrim(p_motivo)
       OR char_length(p_motivo) > 1000
       OR p_motivo ~ '[[:cntrl:]]'
    THEN
        RAISE EXCEPTION 'SOLICITUD_CICLO_VIDA_INVALIDA'
            USING ERRCODE = '22023';
    END IF;

    v_permission := CASE p_accion
        WHEN 'BAJA' THEN 'academico.cadetes.baja'
        WHEN 'BLOQUEO' THEN 'academico.cadetes.bloquear'
        WHEN 'SUSPENSION' THEN 'academico.cadetes.suspender'
        WHEN 'REACTIVACION' THEN 'academico.cadetes.reactivar'
        WHEN 'REINGRESO' THEN 'academico.cadetes.reingreso'
        ELSE NULL
    END;

    IF v_permission IS NULL THEN
        RAISE EXCEPTION 'ACCION_ACADEMICA_NO_PERMITIDA'
            USING ERRCODE = '22023';
    END IF;

    -- Serializacion compatible con el ciclo de acceso institucional.
    PERFORM pg_advisory_xact_lock(73421, 101);

    LOCK TABLE
        system.permissions,
        system.role_permissions,
        system.user_roles
    IN SHARE MODE;

    v_now := clock_timestamp();

    PERFORM u.id
    FROM system.users u
    JOIN institutional.persons p
      ON p.id_persona = u.id_persona
    WHERE u.id = p_actor
      AND u.access_status = 'HABILITADO'
      AND p.estatus = 'ACTIVO'
      AND NOT coalesce(u.access_security_blocked, true)
      AND (
          u.access_suspended_until IS NULL
          OR u.access_suspended_until <= v_now
      )
      AND (
          u.access_valid_from IS NULL
          OR u.access_valid_from <= v_now
      )
      AND (
          u.access_valid_until IS NULL
          OR u.access_valid_until > v_now
      )
    FOR SHARE OF u, p;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'OPERADOR_NO_ELEGIBLE'
            USING ERRCODE = '42501';
    END IF;

    -- Requiere permisos efectivos. DENY tiene precedencia.
    FOREACH v_required IN ARRAY ARRAY[
        'personas.ver',
        'academico.organizacion.ver',
        'academico.participantes.ver',
        v_permission
    ]
    LOOP

        IF NOT EXISTS (
            SELECT 1
            FROM system.user_roles ur
            JOIN system.role_permissions rp
              ON rp.role_id = ur.role_id
            JOIN system.permissions p
              ON p.id = rp.permission_id
            WHERE ur.user_id = p_actor
              AND p.code = v_required
              AND rp.effect = 'ALLOW'
        ) OR EXISTS (
            SELECT 1
            FROM system.user_roles ur
            JOIN system.role_permissions rp
              ON rp.role_id = ur.role_id
            JOIN system.permissions p
              ON p.id = rp.permission_id
            WHERE ur.user_id = p_actor
              AND p.code = v_required
              AND rp.effect = 'DENY'
        ) THEN
            RAISE EXCEPTION 'PERMISO_ACADEMICO_REQUERIDO'
                USING ERRCODE = '42501';
        END IF;

    END LOOP;

    SELECT p.estatus
    INTO v_person_state
    FROM institutional.academic_incorporations i
    JOIN institutional.academic_cohorts c
      ON c.id_cohorte = i.id_cohorte
     AND c.tipo = 'G'
    JOIN institutional.academic_participants a
      ON a.id_participante = i.id_participante
    JOIN institutional.persons p
      ON p.id_persona = a.id_persona
    WHERE i.id_incorporacion = p_incorporacion
    FOR UPDATE OF i
    FOR SHARE OF c, p;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'INCORPORACION_CADETE_NO_LOCALIZADA'
            USING ERRCODE = 'P0002';
    END IF;

    SELECT e.*
    INTO v_old
    FROM institutional.academic_cadet_lifecycle_events e
    WHERE e.id_incorporacion = p_incorporacion
    ORDER BY e.revision DESC
    LIMIT 1;

    IF FOUND THEN
        v_revision := v_old.revision;
        v_previous := v_old.estado_nuevo;
        v_previous_until := v_old.suspension_hasta;
    END IF;

    IF p_revision <> v_revision THEN
        RAISE EXCEPTION 'REVISION_ACADEMICA_OBSOLETA'
            USING ERRCODE = '40001';
    END IF;

    v_now := clock_timestamp();

    v_effective := CASE
        WHEN v_previous = 'SUSPENDIDO'
         AND v_previous_until <= v_now
        THEN 'ACTIVO'
        ELSE v_previous
    END;

    CASE p_accion

        WHEN 'BAJA' THEN
            IF v_effective = 'BAJA' THEN
                RAISE EXCEPTION 'CADETE_YA_EN_BAJA'
                    USING ERRCODE = '23514';
            END IF;

            v_new := 'BAJA';

        WHEN 'BLOQUEO' THEN
            IF v_effective <> 'ACTIVO' THEN
                RAISE EXCEPTION 'BLOQUEO_NO_PROCEDENTE'
                    USING ERRCODE = '23514';
            END IF;

            v_new := 'BLOQUEADO';

        WHEN 'SUSPENSION' THEN
            IF v_effective <> 'ACTIVO' THEN
                RAISE EXCEPTION 'SUSPENSION_NO_PROCEDENTE'
                    USING ERRCODE = '23514';
            END IF;

            v_new := 'SUSPENDIDO';

        WHEN 'REACTIVACION' THEN
            IF v_effective NOT IN (
                'BLOQUEADO', 'SUSPENDIDO'
            ) THEN
                RAISE EXCEPTION 'REACTIVACION_NO_PROCEDENTE'
                    USING ERRCODE = '23514';
            END IF;

            v_new := 'ACTIVO';

        WHEN 'REINGRESO' THEN
            IF v_effective <> 'BAJA' THEN
                RAISE EXCEPTION 'REINGRESO_REQUIERE_BAJA_PREVIA'
                    USING ERRCODE = '23514';
            END IF;

            v_new := 'ACTIVO';

    END CASE;

    -- El reingreso academico no puede revertir una baja global.
    IF v_new = 'ACTIVO'
       AND v_person_state IS DISTINCT FROM 'ACTIVO'
    THEN
        RAISE EXCEPTION 'PERSONA_INSTITUCIONAL_NO_ACTIVA'
            USING ERRCODE = '23514';
    END IF;

    IF p_accion = 'SUSPENSION' THEN

        IF p_suspension_hasta IS NULL
           OR NOT isfinite(p_suspension_hasta)
           OR p_suspension_hasta <= v_now
        THEN
            RAISE EXCEPTION 'VENCIMIENTO_SUSPENSION_INVALIDO'
                USING ERRCODE = '23514';
        END IF;

    ELSIF p_suspension_hasta IS NOT NULL THEN

        RAISE EXCEPTION 'VENCIMIENTO_NO_APLICABLE'
            USING ERRCODE = '23514';

    END IF;

    v_event := pg_catalog.uuidv7();

    -- Se conserva la restriccion institucional de auditoria.
    v_audit_action := CASE p_accion
        WHEN 'BAJA' THEN 'BAJA'
        WHEN 'REINGRESO' THEN 'REINGRESO'
        ELSE 'ACTUALIZACION'
    END;

    INSERT INTO system.activities (
        id_usuario,
        entidad,
        id_entidad,
        accion,
        datos_anteriores,
        datos_nuevos,
        campos_modificados,
        fecha_actividad
    )
    VALUES (
        p_actor,
        'ACADEMICO_CADETE_CICLO_VIDA',
        p_incorporacion::text,
        v_audit_action,
        jsonb_build_object(
            'revision', v_revision,
            'estado_registrado', v_previous,
            'estado_efectivo', v_effective,
            'suspension_hasta', v_previous_until
        ),
        jsonb_build_object(
            'id_evento', v_event,
            'revision', v_revision + 1,
            'accion_academica', p_accion,
            'estado_registrado', v_new,
            'suspension_hasta', p_suspension_hasta,
            'motivo', p_motivo
        ),
        jsonb_build_array(
            'estado_academico',
            'revision',
            'suspension_hasta'
        ),
        v_now
    )
    RETURNING id_actividad INTO v_audit;

    INSERT INTO institutional.academic_cadet_lifecycle_events (
        id_evento,
        id_incorporacion,
        revision,
        accion,
        estado_anterior,
        estado_anterior_efectivo,
        estado_nuevo,
        suspension_anterior_hasta,
        suspension_hasta,
        motivo,
        registrado_por,
        registrado_en,
        id_actividad
    )
    VALUES (
        v_event,
        p_incorporacion,
        v_revision + 1,
        p_accion,
        v_previous,
        v_effective,
        v_new,
        v_previous_until,
        p_suspension_hasta,
        p_motivo,
        p_actor,
        v_now,
        v_audit
    );

    RETURN v_event;

END;
$function$;

REVOKE ALL ON TABLE
    institutional.academic_cadet_lifecycle_events,
    institutional.academic_cadet_lifecycle_current
FROM PUBLIC, siga_app;

GRANT SELECT ON TABLE
    institutional.academic_cadet_lifecycle_events,
    institutional.academic_cadet_lifecycle_current
TO siga_app;

REVOKE ALL ON FUNCTION
    institutional.siga_cadet_lifecycle_transition(
        bigint, uuid, bigint, text, text, timestamptz
    )
FROM PUBLIC, siga_app;

GRANT EXECUTE ON FUNCTION
    institutional.siga_cadet_lifecycle_transition(
        bigint, uuid, bigint, text, text, timestamptz
    )
TO siga_app;

DO $block$
DECLARE
    v_relation text;
BEGIN

    FOREACH v_relation IN ARRAY ARRAY[
        'institutional.academic_cadet_lifecycle_events',
        'institutional.academic_cadet_lifecycle_current'
    ]
    LOOP

        IF NOT has_table_privilege(
            'siga_app', v_relation, 'SELECT'
        ) OR has_any_column_privilege(
            'siga_app', v_relation, 'INSERT'
        ) OR has_any_column_privilege(
            'siga_app', v_relation, 'UPDATE'
        ) OR has_table_privilege(
            'siga_app', v_relation, 'DELETE'
        ) OR has_table_privilege(
            'siga_app', v_relation, 'TRUNCATE'
        ) THEN
            RAISE EXCEPTION 'PRIVILEGIOS_CICLO_VIDA_INCORRECTOS';
        END IF;

    END LOOP;

    IF NOT has_function_privilege(
        'siga_app',
        'institutional.siga_cadet_lifecycle_transition(bigint,uuid,bigint,text,text,timestamptz)',
        'EXECUTE'
    ) THEN
        RAISE EXCEPTION 'FUNCION_INSTITUCIONAL_NO_DISPONIBLE';
    END IF;

END;
$block$;
SQL);

        // Solo permisos academicos focalizados.
        // No modifica permisos globales ni asignaciones de usuarios.

        $now = now();

        foreach ($permissions as $code => $name) {

            $permissionId = $db->table('system.permissions')
                ->insertGetId([
                    'code' => $code,
                    'name' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], 'id');

            $db->table('system.role_permissions')->insert([
                'role_id' => $role->id,
                'permission_id' => $permissionId,
                'effect' => 'ALLOW',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $db->table(
            'system.academic_role_provisioning_audit'
        )->insert([
            'role_id' => $role->id,
            'target_user_id' => $holderId,
            'executor_db' => $identity->actor,
            'operation' => 'PROVISION_CADET_LIFECYCLE_PERMISSIONS',
            'permission_codes' => json_encode(
                array_keys($permissions),
                JSON_THROW_ON_ERROR
            ),
            'authorization_reference' =>
                'PCU-04: instalacion focalizada sujeta a autorizacion institucional',
        ]);

        $linked = $db->table('system.role_permissions as rp')
            ->join(
                'system.permissions as p',
                'p.id',
                '=',
                'rp.permission_id'
            )
            ->where('rp.role_id', $role->id)
            ->where('rp.effect', 'ALLOW')
            ->whereIn('p.code', array_keys($permissions))
            ->count();

        if ($linked !== count($permissions)) {
            throw new RuntimeException(
                'PROVISIONAMIENTO_CICLO_VIDA_INCOMPLETO'
            );
        }

        $events = $db->table(
            'institutional.academic_cadet_lifecycle_events'
        )->count();

        if ($events !== 0) {
            throw new RuntimeException(
                'HISTORIAL_INICIAL_NO_VACIO'
            );
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'REVERSION_REQUIERE_CONSERVACION_DEL_HISTORIAL_Y_AUTORIZACION_EXPRESA'
        );
    }
};
