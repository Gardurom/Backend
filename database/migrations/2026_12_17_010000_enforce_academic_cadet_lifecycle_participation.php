<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FUNCTIONS = [
        'listing' =>
            'institutional.siga_eval_cadet_assignments(bigint)',
        'submission' =>
            'institutional.siga_eval_submit_cadet_answers(uuid,jsonb,text,bigint)',
        'capture' =>
            'institutional.siga_eval_capture_cadet_eligibility()',
        'transition' =>
            'institutional.siga_cadet_lifecycle_transition(bigint,uuid,bigint,text,text,timestamptz)',
    ];

    private const FINGERPRINTS = [
        'listing' => 'de855811a2bddd27a298302996cf55e5e6974330c16e8b01ce40a32b684edd1f',
        'submission' => '0b768ff4e6d3200918ef6c124a424920a16a28251bb95a2efc784127f85f25cf',
        'capture' => 'e7dfe74c4a05ba1f34e9f92a64e49c1c74fc555e76736c2a7ea0a798c0e6d809',
        'transition' => 'df8e70f210739d2ca21e110c7c3963e0336a4cb6f841400fbb5ce743e552ed0d',
    ];

    private function requireControl(
        bool $condition,
        string $control
    ): void {
        if (!$condition) {
            throw new RuntimeException($control);
        }
    }

    private function inspect(string $signature): array
    {
        $row = DB::selectOne("
            SELECT
                p.oid::text AS oid,
                pg_get_userbyid(p.proowner) AS owner,
                p.proacl::text AS acl,
                p.proconfig::text AS config,
                p.prosecdef AS security_definer,
                p.provolatile AS volatility,
                p.proparallel AS parallel,
                p.proisstrict AS strict,
                p.proleakproof AS leakproof,
                pg_get_functiondef(p.oid) AS definition
            FROM pg_proc p
            WHERE p.oid = to_regprocedure(?)
        ", [$signature]);

        $this->requireControl(
            $row !== null,
            'FUNCION_INSTITUCIONAL_AUSENTE'
        );

        $result = (array) $row;
        $result['definition'] = rtrim(
            $result['definition'],
            "\r\n"
        );

        return $result;
    }

    private function replaceOne(
        string $definition,
        string $anchor,
        string $replacement,
        string $control
    ): string {
        $changed = str_replace(
            $anchor,
            $replacement,
            $definition,
            $count
        );

        $this->requireControl($count === 1, $control);

        return $changed;
    }

    public function plan(): array
    {
        $originals = [];

        foreach (self::FUNCTIONS as $key => $signature) {
            $originals[$key] = $this->inspect($signature);

            $this->requireControl(
                hash('sha256', $originals[$key]['definition'])
                    === self::FINGERPRINTS[$key],
                'CONTRATO_INSTALADO_MODIFICADO_'.strtoupper($key)
            );
        }

        foreach (['listing', 'submission'] as $key) {
            $this->requireControl(
                $originals[$key]['owner'] === 'siga_owner'
                && (bool) $originals[$key]['security_definer'],
                'SEGURIDAD_FUNCION_ORIGINAL'
            );
        }

        $this->requireControl(
            preg_match(
                '/pg_advisory_xact_lock\s*\(\s*73421\s*,\s*101\s*\)/i',
                $originals['transition']['definition']
            ) === 1,
            'CERROJO_CICLO_VIDA_NO_CONCILIADO'
        );

        $listingAnchor = <<<'SQL'
                WHEN CURRENT_TIMESTAMP < a.apertura_evaluacion
SQL;

        $listingReplacement = <<<'SQL'
                -- Preserve historical evaluations and eligibility snapshots.
                -- Restrict new participation for non-active cadets.
                WHEN c.tipo = 'G'
                     AND CURRENT_TIMESTAMP < a.cierre_evaluacion
                     AND NOT EXISTS (
                         SELECT 1
                         FROM institutional.academic_cadet_lifecycle_current lc
                         WHERE lc.id_incorporacion = i.id_incorporacion
                           AND lc.estado_efectivo = 'ACTIVO'
                     )
                    THEN 'DESHABILITADA'
                WHEN CURRENT_TIMESTAMP < a.apertura_evaluacion
SQL;

        $listing = $this->replaceOne(
            $originals['listing']['definition'],
            $listingAnchor,
            $listingReplacement,
            'ANCLA_LISTADO_NO_UNICA'
        );

        $evaluated = strpos($listing, "THEN 'EVALUADA'");
        $restricted = strpos(
            $listing,
            'FROM institutional.academic_cadet_lifecycle_current lc'
        );

        $this->requireControl(
            $evaluated !== false
            && $restricted !== false
            && $evaluated < $restricted,
            'HISTORIAL_EVALUACIONES_DEBE_PRECEDER_RESTRICCION'
        );

        $submissionAnchor =
            '    -- Exactamente 21 valores, todos enteros de 1 a 5.';

        $submissionReplacement = <<<'SQL'
    -- Serialize new academic participation with lifecycle transitions.
    PERFORM pg_advisory_xact_lock(73421, 101);

    -- Apply the restriction only to the authenticated cadet and
    -- to the exact assignment and eligible incorporation.
    IF EXISTS (
        SELECT 1
        FROM institutional.academic_teacher_evaluation_eligibilities e
        JOIN institutional.academic_incorporations i
          ON i.id_incorporacion = e.id_incorporacion
        JOIN institutional.academic_cohorts c
          ON c.id_cohorte = i.id_cohorte
        JOIN institutional.academic_participants p
          ON p.id_participante = i.id_participante
        JOIN system.users u
          ON u.id_persona = p.id_persona
        WHERE u.id = p_actor
          AND e.id_asignacion = p_assignment
          AND e.estado = 'HABILITADA'
          AND c.tipo = 'G'
          AND NOT EXISTS (
              SELECT 1
              FROM institutional.academic_cadet_lifecycle_current lc
              WHERE lc.id_incorporacion = i.id_incorporacion
                AND lc.estado_efectivo = 'ACTIVO'
          )
    ) THEN
        RAISE EXCEPTION 'CADETE_CICLO_VIDA_RESTRINGIDO'
            USING ERRCODE = '42501';
    END IF;

    -- Exactamente 21 valores, todos enteros de 1 a 5.
SQL;

        $submission = $this->replaceOne(
            $originals['submission']['definition'],
            $submissionAnchor,
            $submissionReplacement,
            'ANCLA_ENVIO_NO_UNICA'
        );

        $identityAnchor = <<<'SQL'
    IF NOT FOUND THEN
        RAISE EXCEPTION 'CADETE_SIN_ASIGNACION'
            USING ERRCODE = '42501';
    END IF;
SQL;

        $identityReplacement = <<<'SQL'
    IF NOT FOUND THEN
        RAISE EXCEPTION 'CADETE_SIN_ASIGNACION'
            USING ERRCODE = '42501';
    END IF;

    -- Revalidate the exact incorporation selected by the original
    -- institutional eligibility contract.
    IF EXISTS (
        SELECT 1
        FROM institutional.academic_incorporations i
        JOIN institutional.academic_cohorts c
          ON c.id_cohorte = i.id_cohorte
        WHERE i.id_incorporacion = v_incorporation
          AND c.tipo = 'G'
          AND NOT EXISTS (
              SELECT 1
              FROM institutional.academic_cadet_lifecycle_current lc
              WHERE lc.id_incorporacion = i.id_incorporacion
                AND lc.estado_efectivo = 'ACTIVO'
          )
    ) THEN
        RAISE EXCEPTION 'CADETE_CICLO_VIDA_RESTRINGIDO'
            USING ERRCODE = '42501';
    END IF;
SQL;

        $submission = $this->replaceOne(
            $submission,
            $identityAnchor,
            $identityReplacement,
            'ANCLA_INCORPORACION_NO_UNICA'
        );

        return [
            'originals' => $originals,
            'changes' => [
                'listing' => $listing,
                'submission' => $submission,
            ],
        ];
    }

    public function up(): void
    {
        $identity = DB::selectOne("
            SELECT
                current_database() AS db,
                session_user AS session_role,
                current_user AS current_role
        ");

        $this->requireControl(
            $identity->db === 'siga'
            && $identity->session_role === 'siga_migrator'
            && $identity->current_role === 'siga_migrator',
            'MIGRADOR_INSTITUCIONAL_REQUERIDO'
        );

        $this->requireControl(
            DB::connection()->transactionLevel() > 0,
            'TRANSACCION_MIGRACION_REQUERIDA'
        );

        DB::statement('SET LOCAL ROLE siga_owner');

        $plan = $this->plan();

        foreach ($plan['changes'] as $key => $definition) {
            $this->requireControl(
                preg_match(
                    '/^CREATE OR REPLACE FUNCTION\s+/i',
                    $definition
                ) === 1,
                'DEFINICION_FUNCION_NO_APROBADA'
            );

            DB::unprepared($definition);
        }

        foreach (self::FUNCTIONS as $key => $signature) {
            $after = $this->inspect($signature);
            $before = $plan['originals'][$key];

            $expectedDefinition =
                $plan['changes'][$key] ?? $before['definition'];

            $this->requireControl(
                $after['definition'] === $expectedDefinition,
                'DEFINICION_FINAL_INCORRECTA_'.strtoupper($key)
            );

            unset($before['definition'], $after['definition']);

            $this->requireControl(
                $before === $after,
                'METADATOS_FUNCION_ALTERADOS_'.strtoupper($key)
            );
        }

        DB::statement('RESET ROLE');
    }

    public function down(): void
    {
        throw new RuntimeException(
            'REVERSION_REQUIERE_CONCILIACION_INSTITUCIONAL'
        );
    }
};
