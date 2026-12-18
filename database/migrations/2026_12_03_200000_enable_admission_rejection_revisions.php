<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::transactionLevel() < 1) throw new RuntimeException('C83_REQUIERE_TRANSACCION');
        DB::statement('SET LOCAL ROLE siga_owner');
        DB::unprepared(<<<'SQL'
ALTER TABLE institutional.admission_import_attempts
    ALTER COLUMN import_batch_id DROP NOT NULL,
    DROP CONSTRAINT adm_attempt_state_check,
    ADD CONSTRAINT adm_attempt_state_check CHECK (estado_recepcion IN (
        'RECIBIDO','EN_REVISION','OBSERVADO','APTO','ACEPTADO','SUSTITUIDO','CANCELADO',
        'RECHAZO_PENDIENTE','RECHAZADO')),
    ADD CONSTRAINT adm_attempt_rejection_batch_check CHECK (
        (estado_recepcion = 'RECHAZADO' AND import_batch_id IS NULL)
        OR estado_recepcion = 'RECHAZO_PENDIENTE'
        OR (estado_recepcion NOT IN ('RECHAZADO','RECHAZO_PENDIENTE') AND import_batch_id IS NOT NULL));

-- The server must call FINALIZAR only after verified filesystem cleanup.
-- PostgreSQL cannot attest filesystem absence; this function attests relational cleanup only.
CREATE FUNCTION institutional.siga_aspirante_rechazo(p_intento uuid,p_actor bigint,p_fase text)
RETURNS text
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp
AS $fn$
DECLARE
    a institutional.admission_import_attempts%ROWTYPE;
    b system.import_batches%ROWTYPE;
    permiso text;
    evento integer;
    nfilas integer;
    ndocs integer;
BEGIN
    IF p_intento IS NULL OR p_actor IS NULL OR p_actor < 1 OR p_fase IS NULL
       OR p_fase NOT IN ('INICIAR','FINALIZAR') THEN
        RAISE EXCEPTION 'C83_SOLICITUD_INVALIDA';
    END IF;
    -- Same permissions as the existing receive/discard endpoint. DENY prevails.
    FOREACH permiso IN ARRAY ARRAY['aspirantes.recibir_entregas','aspirantes.consultar_recepcion'] LOOP
        IF NOT EXISTS (SELECT 1 FROM system.user_roles ur JOIN system.role_permissions rp ON rp.role_id=ur.role_id
            JOIN system.permissions p ON p.id=rp.permission_id
            WHERE ur.user_id=p_actor AND p.code=permiso AND rp.effect='ALLOW')
        OR EXISTS (SELECT 1 FROM system.user_roles ur JOIN system.role_permissions rp ON rp.role_id=ur.role_id
            JOIN system.permissions p ON p.id=rp.permission_id
            WHERE ur.user_id=p_actor AND p.code=permiso AND rp.effect='DENY') THEN
            RAISE EXCEPTION 'C83_NO_AUTORIZADO';
        END IF;
    END LOOP;
    SELECT * INTO a FROM institutional.admission_import_attempts WHERE id_intento=p_intento FOR UPDATE;
    IF NOT FOUND THEN RAISE EXCEPTION 'C83_INTENTO_NO_DISPONIBLE'; END IF;
    IF a.estado_recepcion NOT IN ('EN_REVISION','RECHAZO_PENDIENTE','RECHAZADO') THEN
        RAISE EXCEPTION 'C83_ESTADO_PROTEGIDO';
    END IF;
    IF a.import_batch_id IS NOT NULL THEN
        SELECT * INTO b FROM system.import_batches WHERE id=a.import_batch_id FOR UPDATE;
        IF NOT FOUND OR b.created_by<>p_actor OR b.uuid<>p_intento OR b.import_type<>'ASPIRANTES_RECEPCION'
            OR b.status<>'UPLOADED' OR b.storage_disk<>'local'
            OR b.storage_path <> 'aspirantes_c81_lotes/u'||p_actor::text||'/aspirantes/temporales/'||p_intento::text||'/'||p_intento::text||'/source.xlsx'
            OR b.processed_rows<>0 OR b.confirmed_at IS NOT NULL THEN
            RAISE EXCEPTION 'C83_LOTE_PROTEGIDO';
        END IF;
    ELSIF NOT EXISTS (SELECT 1 FROM institutional.admission_review_events e
         WHERE e.id_intento=p_intento AND e.resultado='RECHAZO_INICIADO' AND e.id_usuario_responsable=p_actor) THEN
        RAISE EXCEPTION 'C83_NO_AUTORIZADO';
    END IF;
    IF a.estado_recepcion='RECHAZADO' THEN
        IF p_fase='FINALIZAR' AND EXISTS (SELECT 1 FROM institutional.admission_review_events e
            WHERE e.id_intento=p_intento AND e.resultado='RECHAZO_CONCLUIDO' AND e.id_usuario_responsable=p_actor)
            AND NOT EXISTS (SELECT 1 FROM institutional.admission_documents d WHERE d.id_intento=p_intento) THEN
            RETURN 'RECHAZADO';
        END IF;
        RAISE EXCEPTION 'C83_ESTADO_PROTEGIDO';
    END IF;
    IF EXISTS (SELECT 1 FROM institutional.admission_import_attempts x WHERE x.id_intento_anterior=p_intento)
       OR EXISTS (SELECT 1 FROM institutional.admission_participations x WHERE x.id_intento_origen=p_intento OR x.import_batch_id_origen=a.import_batch_id)
       OR EXISTS (SELECT 1 FROM institutional.person_contacts x WHERE x.id_intento_fin_vigencia=p_intento)
       OR EXISTS (SELECT 1 FROM institutional.admission_review_events e WHERE e.id_intento=p_intento
          AND (e.resultado IN ('INTENCION_AUTORIZADA','ACEPTACION_COMPROBADA') OR e.reporte_storage_path IS NOT NULL OR e.reporte_validacion IS NOT NULL))
       OR EXISTS (SELECT 1 FROM system.document_access_events e JOIN institutional.admission_documents d ON d.id_documento=e.id_documento WHERE d.id_intento=p_intento)
       OR EXISTS (SELECT 1 FROM system.import_rows r WHERE r.import_batch_id=a.import_batch_id AND r.status<>'PENDING')
       OR EXISTS (SELECT 1 FROM institutional.admission_documents d WHERE d.id_intento=p_intento AND
            (d.storage_disk IS DISTINCT FROM 'local' OR d.estado_validacion<>'VALIDO' OR d.folio_normalizado IS NULL OR
             d.storage_path IS DISTINCT FROM 'aspirantes_c81_lotes/u'||p_actor::text||'/aspirantes/temporales/'||p_intento::text||'/'||p_intento::text||'/pdf/'||d.folio_normalizado||'.pdf')) THEN
        RAISE EXCEPTION 'C83_REFERENCIAS_PROTEGIDAS';
    END IF;
    SELECT count(*) INTO nfilas FROM system.import_rows WHERE import_batch_id=a.import_batch_id;
    SELECT count(*) INTO ndocs FROM institutional.admission_documents WHERE id_intento=p_intento;
    IF a.import_batch_id IS NULL AND ndocs<>0 THEN RAISE EXCEPTION 'C83_REFERENCIAS_PROTEGIDAS'; END IF;
    IF a.import_batch_id IS NOT NULL AND (nfilas<>b.total_rows OR ndocs<>b.total_rows OR nfilas<1) THEN
        RAISE EXCEPTION 'C83_INTEGRIDAD_LOTE';
    END IF;
    SELECT coalesce(max(numero_evento),0)+1 INTO evento FROM institutional.admission_review_events WHERE id_intento=p_intento;
    IF p_fase='INICIAR' THEN
        IF a.estado_recepcion='RECHAZO_PENDIENTE' THEN
            IF NOT EXISTS (SELECT 1 FROM institutional.admission_review_events e WHERE e.id_intento=p_intento AND e.resultado='RECHAZO_INICIADO' AND e.id_usuario_responsable=p_actor) THEN RAISE EXCEPTION 'C83_INTEGRIDAD_RECHAZO'; END IF;
            RETURN 'RECHAZO_PENDIENTE';
        END IF;
        UPDATE institutional.admission_import_attempts SET estado_recepcion='RECHAZO_PENDIENTE',updated_at=now() WHERE id_intento=p_intento;
        INSERT INTO institutional.admission_review_events (id_intento,numero_evento,tipo_evento,estado_anterior,estado_nuevo,resultado,codigo_motivo,id_usuario_responsable,origen_ejecucion,resumen)
        VALUES (p_intento,evento,'CAMBIO_ESTADO','EN_REVISION','RECHAZO_PENDIENTE','RECHAZO_INICIADO','RECHAZO_USUARIO',p_actor,'USUARIO',jsonb_build_object('filas',nfilas,'documentos',ndocs,'es_aceptacion',false));
        RETURN 'RECHAZO_PENDIENTE';
    END IF;
    IF a.estado_recepcion<>'RECHAZO_PENDIENTE' OR NOT EXISTS (SELECT 1 FROM institutional.admission_review_events e WHERE e.id_intento=p_intento AND e.resultado='RECHAZO_INICIADO' AND e.id_usuario_responsable=p_actor) THEN
        RAISE EXCEPTION 'C83_RECHAZO_NO_INICIADO';
    END IF;
    -- No cascades or generic DELETE grants. Foreign keys remain authoritative.
    DELETE FROM institutional.admission_documents WHERE id_intento=p_intento;
    IF a.import_batch_id IS NOT NULL THEN
        DELETE FROM system.import_rows WHERE import_batch_id=a.import_batch_id;
    END IF;
    UPDATE institutional.admission_import_attempts SET import_batch_id=NULL,estado_recepcion='RECHAZADO',updated_at=now() WHERE id_intento=p_intento;
    IF a.import_batch_id IS NOT NULL THEN
        DELETE FROM system.import_batches WHERE id=a.import_batch_id AND uuid=p_intento AND import_type='ASPIRANTES_RECEPCION';
        IF NOT FOUND THEN RAISE EXCEPTION 'C83_INTEGRIDAD_LOTE'; END IF;
    END IF;
    INSERT INTO institutional.admission_review_events (id_intento,numero_evento,tipo_evento,estado_anterior,estado_nuevo,resultado,codigo_motivo,id_usuario_responsable,origen_ejecucion,resumen)
    VALUES (p_intento,evento,'CAMBIO_ESTADO','RECHAZO_PENDIENTE','RECHAZADO','RECHAZO_CONCLUIDO','LIMPIEZA_RELACIONAL',p_actor,'USUARIO',jsonb_build_object('filas_eliminadas',nfilas,'documentos_eliminados',ndocs,'es_aceptacion',false));
    RETURN 'RECHAZADO';
END;
$fn$;
REVOKE ALL ON FUNCTION institutional.siga_aspirante_rechazo(uuid,bigint,text) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION institutional.siga_aspirante_rechazo(uuid,bigint,text) TO siga_app;
SQL);
        DB::statement('RESET ROLE');
    }

    public function down(): void
    {
        throw new RuntimeException('C83: rollback destructivo no autorizado; usar procedimiento de recuperacion documentado.');
    }
};
