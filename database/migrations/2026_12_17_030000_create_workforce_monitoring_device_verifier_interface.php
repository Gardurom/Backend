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
            'SELECT current_database() AS database_name,
                    session_user AS actor'
        );

        if (
            $db->getDriverName() !== 'pgsql'
            || $db->transactionLevel() < 1
            || $identity->database_name !== 'siga'
            || $identity->actor !== 'siga_migrator'
        ) {
            throw new RuntimeException(
                'MIGRADOR_INSTITUCIONAL_REQUERIDO'
            );
        }

        $db->statement('SET LOCAL ROLE siga_owner');

        $db->statement("SET LOCAL lock_timeout = '5s'");

        $db->unprepared(<<<'SQL'

DO $block$
DECLARE
    verifier record;
BEGIN
    SELECT * INTO verifier
    FROM pg_catalog.pg_roles
    WHERE rolname = 'siga_device_verifier';

    IF NOT FOUND THEN
        RAISE EXCEPTION 'ROL_TECNICO_AUSENTE';
    END IF;

    IF verifier.rolcanlogin
       OR verifier.rolsuper
       OR verifier.rolcreaterole
       OR verifier.rolcreatedb
       OR verifier.rolinherit
       OR verifier.rolreplication
       OR verifier.rolbypassrls
    THEN
        RAISE EXCEPTION 'ROL_TECNICO_INCOMPATIBLE';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM pg_catalog.pg_auth_members
        WHERE member = verifier.oid
           OR roleid = verifier.oid
    ) THEN
        RAISE EXCEPTION 'MEMBRESIA_NO_AUTORIZADA';
    END IF;

    IF pg_catalog.has_schema_privilege(
        verifier.oid, 'institutional', 'USAGE,CREATE'
    ) OR pg_catalog.has_schema_privilege(
        verifier.oid, 'system', 'USAGE,CREATE'
    ) OR pg_catalog.has_schema_privilege(
        verifier.oid, 'public', 'CREATE'
    ) THEN
        RAISE EXCEPTION 'PRIVILEGIOS_PREEXISTENTES_NO_AUTORIZADOS';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM pg_catalog.pg_class c
        JOIN pg_catalog.pg_namespace n
          ON n.oid = c.relnamespace
        WHERE n.nspname IN ('system','institutional')
          AND c.relkind IN ('r','p','v','m','f')
          AND (
              pg_catalog.has_table_privilege(
                  verifier.oid,
                  c.oid,
                  'SELECT,INSERT,UPDATE,DELETE,TRUNCATE,REFERENCES,TRIGGER'
              )
              OR pg_catalog.has_any_column_privilege(
                  verifier.oid,
                  c.oid,
                  'SELECT,INSERT,UPDATE,REFERENCES'
              )
          )
    ) THEN
        RAISE EXCEPTION 'ACCESO_DIRECTO_NO_AUTORIZADO';
    END IF;
END;
$block$;

CREATE SCHEMA device_verifier AUTHORIZATION siga_owner;

REVOKE ALL ON SCHEMA device_verifier
FROM PUBLIC, siga_app, siga_reader, siga_geoserver;

GRANT USAGE ON SCHEMA device_verifier
TO siga_device_verifier;

COMMENT ON SCHEMA device_verifier IS
'SIGA-C2-EF06-P11-VERIFIER-001';

CREATE FUNCTION device_verifier.issue_challenge(
    p_device uuid,
    p_credential uuid,
    p_nonce text
)
RETURNS TABLE (
    challenge_id uuid,
    nonce_hex text,
    expires_at timestamptz
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
BEGIN
    IF session_user <> 'siga_device_verifier' THEN
        RAISE EXCEPTION 'IDENTIDAD_TECNICA_REQUERIDA'
            USING ERRCODE = '42501';
    END IF;

    IF p_device IS NULL
       OR p_credential IS NULL
       OR p_nonce IS NULL
       OR p_nonce !~ '^[0-9a-f]{64}$'
       OR p_nonce = repeat('0',64)
    THEN
        RETURN;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.workforce_monitoring_device_credentials c
        WHERE c.id_credencial = p_credential
          AND c.id_dispositivo = p_device
    ) THEN
        RETURN;
    END IF;

    PERFORM institutional.monitoring_device_identity_eligible(
        p_credential
    );

    RETURN QUERY
    INSERT INTO
        institutional.workforce_monitoring_device_challenges AS ch
        (id_credencial, nonce_hex)
    VALUES (p_credential, p_nonce)
    RETURNING
        ch.id_desafio,
        ch.nonce_hex::text,
        ch.vigente_hasta;
END;
$function$;

CREATE FUNCTION device_verifier.read_challenge(
    p_device uuid,
    p_credential uuid,
    p_challenge uuid
)
RETURNS TABLE (
    public_key_hex text,
    nonce_hex text
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
BEGIN
    IF session_user <> 'siga_device_verifier' THEN
        RAISE EXCEPTION 'IDENTIDAD_TECNICA_REQUERIDA'
            USING ERRCODE = '42501';
    END IF;

    IF p_device IS NULL
       OR p_credential IS NULL
       OR p_challenge IS NULL
    THEN
        RETURN;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM institutional.workforce_monitoring_device_credentials c
        WHERE c.id_credencial = p_credential
          AND c.id_dispositivo = p_device
    ) THEN
        RETURN;
    END IF;

    PERFORM institutional.monitoring_device_identity_eligible(
        p_credential
    );

    RETURN QUERY
    SELECT
        c.clave_publica_hex::text,
        d.nonce_hex::text
    FROM institutional.workforce_monitoring_device_challenges d
    JOIN institutional.workforce_monitoring_device_credentials c
      ON c.id_credencial = d.id_credencial
    WHERE d.id_desafio = p_challenge
      AND d.id_credencial = p_credential
      AND c.id_dispositivo = p_device
      AND d.created_at <= clock_timestamp()
      AND d.vigente_hasta > clock_timestamp()
      AND NOT EXISTS (
          SELECT 1
          FROM institutional.workforce_monitoring_challenge_consumptions x
          WHERE x.id_desafio = d.id_desafio
      );
END;
$function$;

CREATE FUNCTION device_verifier.consume_verified_challenge(
    p_device uuid,
    p_credential uuid,
    p_challenge uuid,
    p_nonce text
)
RETURNS boolean
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = pg_catalog, pg_temp
AS $function$
BEGIN
    IF session_user <> 'siga_device_verifier' THEN
        RAISE EXCEPTION 'IDENTIDAD_TECNICA_REQUERIDA'
            USING ERRCODE = '42501';
    END IF;

    -- Exclusiva del proceso PHP de confianza.
    -- PostgreSQL no verifica directamente la firma Ed25519.

    PERFORM 1
    FROM device_verifier.read_challenge(
        p_device,
        p_credential,
        p_challenge
    ) AS proof
    WHERE proof.nonce_hex = p_nonce;

    IF NOT FOUND THEN
        RETURN false;
    END IF;

    INSERT INTO
        institutional.workforce_monitoring_challenge_consumptions
        (id_desafio)
    VALUES (p_challenge);

    RETURN true;
END;
$function$;

REVOKE ALL ON FUNCTION
    device_verifier.issue_challenge(uuid,uuid,text),
    device_verifier.read_challenge(uuid,uuid,uuid),
    device_verifier.consume_verified_challenge(uuid,uuid,uuid,text)
FROM PUBLIC, siga_app, siga_reader, siga_geoserver;

GRANT EXECUTE ON FUNCTION
    device_verifier.issue_challenge(uuid,uuid,text),
    device_verifier.read_challenge(uuid,uuid,uuid),
    device_verifier.consume_verified_challenge(uuid,uuid,uuid,text)
TO siga_device_verifier;

SQL);
    }

    public function down(): void
    {
        throw new RuntimeException(
            'El retiro de la interfaz requiere autorizacion institucional.'
        );
    }
};