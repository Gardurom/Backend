<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLES = [
        'institutional.events',
        'institutional.event_participants',
        'institutional.event_registrations',
        'institutional.event_registration_qr',
        'institutional.event_entries',
    ];

    private const REQUIRED_COLUMNS = [
        'institutional.events' => [
            'id_evento', 'nombre', 'tipo', 'tema_principal',
            'sede', 'direccion', 'latitud', 'longitud',
            'fecha_inicio', 'fecha_fin', 'capacidad', 'estado',
            'modalidad', 'indicaciones', 'creado_por_usuario_id',
            'created_at', 'updated_at',
        ],
        'institutional.event_participants' => [
            'id_participante', 'tipo_vinculo', 'id_persona',
            'nombre_completo', 'tipo_identificacion',
            'numero_identificacion', 'email', 'telefono',
            'area', 'cargo', 'organizacion_origen',
            'habilitacion', 'created_at', 'updated_at',
        ],
        'institutional.event_registrations' => [
            'id_inscripcion', 'id_evento', 'id_participante',
            'fecha_registro', 'via_inscripcion', 'estado',
            'rol_evento', 'requerimientos_especiales',
            'autorizaciones', 'registrado_por_usuario_id',
            'created_at', 'updated_at',
        ],
        'institutional.event_registration_qr' => [
            'id_inscripcion', 'uid_qr', 'fecha_emision',
            'caduca_en', 'estado', 'created_at', 'updated_at',
        ],
        'institutional.event_entries' => [
            'id_entrada', 'id_inscripcion',
            'registrado_por_usuario_id', 'fecha_entrada',
        ],
    ];

    private const REQUIRED_CONSTRAINTS = [
        'institutional.events' => [
            'events_pkey',
            'events_creado_por_usuario_id_fkey',
            'events_capacidad_valida',
            'events_coordenadas_completas',
            'events_estado_valido',
            'events_fechas_validas',
            'events_latitud_valida',
            'events_longitud_valida',
            'events_modalidad_valida',
            'events_nombre_valido',
            'events_tema_valido',
            'events_tipo_valido',
        ],
        'institutional.event_participants' => [
            'event_participants_pkey',
            'event_participants_id_persona_fkey',
            'event_participants_habilitacion_chk',
            'event_participants_identidad_chk',
            'event_participants_vinculo_chk',
        ],
        'institutional.event_registrations' => [
            'event_registrations_pkey',
            'event_registrations_unica',
            'event_registrations_id_evento_fkey',
            'event_registrations_id_participante_fkey',
            'event_registrations_registrado_por_usuario_id_fkey',
            'event_registrations_autorizaciones_chk',
            'event_registrations_estado_chk',
            'event_registrations_rol_chk',
            'event_registrations_via_chk',
        ],
        'institutional.event_registration_qr' => [
            'event_registration_qr_pkey',
            'event_registration_qr_uid_qr_key',
            'event_registration_qr_id_inscripcion_fkey',
            'event_registration_qr_caducidad_chk',
            'event_registration_qr_estado_chk',
        ],
        'institutional.event_entries' => [
            'event_entries_pkey',
            'event_entries_inscripcion_unica',
            'event_entries_inscripcion_fkey',
            'event_entries_operador_fkey',
        ],
    ];

    private const REQUIRED_INDEXES = [
        'institutional.events' => [
            'events_pkey',
            'events_creador_idx',
            'events_estado_fecha_idx',
        ],
        'institutional.event_participants' => [
            'event_participants_pkey',
            'event_participants_persona_uidx',
        ],
        'institutional.event_registrations' => [
            'event_registrations_pkey',
            'event_registrations_unica',
            'event_registrations_evento_estado_idx',
            'event_registrations_participante_idx',
        ],
        'institutional.event_registration_qr' => [
            'event_registration_qr_pkey',
            'event_registration_qr_uid_qr_key',
        ],
        'institutional.event_entries' => [
            'event_entries_pkey',
            'event_entries_inscripcion_unica',
        ],
    ];

    private function verifyExistingTables(): void
    {
        foreach (self::TABLES as $table) {
            $columns = DB::select(
                "SELECT a.attname
                 FROM pg_attribute a
                 WHERE a.attrelid = to_regclass(?)
                   AND a.attnum > 0
                   AND NOT a.attisdropped",
                [$table]
            );

            $actualColumns = array_column(
                array_map(fn ($row) => (array) $row, $columns),
                'attname'
            );

            $missingColumns = array_diff(
                self::REQUIRED_COLUMNS[$table],
                $actualColumns
            );

            if ($missingColumns !== []) {
                throw new \RuntimeException(
                    'Columnas faltantes en ' . $table . ': ' .
                    implode(', ', $missingColumns)
                );
            }

            $constraints = DB::select(
                "SELECT conname
                 FROM pg_constraint
                 WHERE conrelid = to_regclass(?)",
                [$table]
            );

            $actualConstraints = array_column(
                array_map(fn ($row) => (array) $row, $constraints),
                'conname'
            );

            $missingConstraints = array_diff(
                self::REQUIRED_CONSTRAINTS[$table],
                $actualConstraints
            );

            if ($missingConstraints !== []) {
                throw new \RuntimeException(
                    'Restricciones faltantes en ' . $table . ': ' .
                    implode(', ', $missingConstraints)
                );
            }

            [$schema, $name] = explode('.', $table, 2);

            $indexes = DB::select(
                "SELECT indexname
                 FROM pg_indexes
                 WHERE schemaname = ?
                   AND tablename = ?",
                [$schema, $name]
            );

            $actualIndexes = array_column(
                array_map(fn ($row) => (array) $row, $indexes),
                'indexname'
            );

            $missingIndexes = array_diff(
                self::REQUIRED_INDEXES[$table],
                $actualIndexes
            );

            if ($missingIndexes !== []) {
                throw new \RuntimeException(
                    'Indices faltantes en ' . $table . ': ' .
                    implode(', ', $missingIndexes)
                );
            }
        }
    }

    public function up(): void
    {
        if (DB::connection()->getDatabaseName() !== 'siga') {
            throw new \RuntimeException(
                'La base institucional autorizada debe ser siga.'
            );
        }

        $existing = 0;

        foreach (self::TABLES as $table) {
            $result = DB::selectOne(
                'SELECT to_regclass(?) AS relation',
                [$table]
            );

            if ($result && $result->relation !== null) {
                $existing++;
            }
        }

        if ($existing === count(self::TABLES)) {
            // Instalacion existente: no modificar sus estructuras.
            $this->verifyExistingTables();

            return;
        }

        if ($existing !== 0) {
            throw new \RuntimeException(
                'Instalacion parcial de Eventos. Conciliar antes de migrar.'
            );
        }

        $appRole = getenv('SIGA_APP_DB_ROLE');

        if (
            !is_string($appRole) ||
            !preg_match('/^[a-z][a-z0-9_]*$/', $appRole)
        ) {
            throw new \RuntimeException(
                'Definir SIGA_APP_DB_ROLE para la instalacion destino.'
            );
        }

        $role = DB::selectOne(
            'SELECT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = ?) AS existe',
            [$appRole]
        );

        if (!$role || !$role->existe) {
            throw new \RuntimeException(
                'El rol PostgreSQL de la aplicacion no existe.'
            );
        }

        foreach ([
            'institutional.persons',
            'system.users',
        ] as $dependency) {
            $result = DB::selectOne(
                'SELECT to_regclass(?) AS relation',
                [$dependency]
            );

            if (!$result || $result->relation === null) {
                throw new \RuntimeException(
                    'Dependencia inexistente: ' . $dependency
                );
            }
        }

        $identity = DB::selectOne(<<<'SQL'
SELECT
  r.rolsuper AS superusuario,
  has_schema_privilege(
      current_user, 'institutional', 'CREATE'
  ) AS puede_crear
FROM pg_roles r
WHERE r.rolname = current_user
SQL);

        if (
            !$identity ||
            (!$identity->superusuario && !$identity->puede_crear)
        ) {
            throw new \RuntimeException(
                'La creacion requiere una conexion administrativa.'
            );
        }

        DB::statement(<<<'SQL'
CREATE TABLE institutional.events (
    id_evento uuid NOT NULL DEFAULT gen_random_uuid(),
    nombre varchar(250) NOT NULL,
    tipo varchar(100) NOT NULL,
    tema_principal text NOT NULL,
    sede varchar(250),
    direccion text,
    latitud numeric(9,6),
    longitud numeric(9,6),
    fecha_inicio timestamptz NOT NULL,
    fecha_fin timestamptz NOT NULL,
    capacidad integer,
    estado varchar(20) NOT NULL DEFAULT 'PLANEADO',
    modalidad varchar(20) NOT NULL,
    indicaciones text,
    creado_por_usuario_id bigint NOT NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT events_pkey PRIMARY KEY (id_evento),
    CONSTRAINT events_creado_por_usuario_id_fkey
        FOREIGN KEY (creado_por_usuario_id)
        REFERENCES system.users(id) ON DELETE RESTRICT,
    CONSTRAINT events_capacidad_valida
        CHECK (capacidad IS NULL OR capacidad > 0),
    CONSTRAINT events_coordenadas_completas
        CHECK (
            (latitud IS NULL AND longitud IS NULL)
            OR (latitud IS NOT NULL AND longitud IS NOT NULL)
        ),
    CONSTRAINT events_estado_valido
        CHECK (estado IN (
            'PLANEADO', 'PUBLICADO', 'EN_CURSO',
            'CERRADO', 'CANCELADO'
        )),
    CONSTRAINT events_fechas_validas
        CHECK (fecha_fin > fecha_inicio),
    CONSTRAINT events_latitud_valida
        CHECK (latitud IS NULL OR latitud BETWEEN -90 AND 90),
    CONSTRAINT events_longitud_valida
        CHECK (longitud IS NULL OR longitud BETWEEN -180 AND 180),
    CONSTRAINT events_modalidad_valida
        CHECK (modalidad IN ('PRESENCIAL', 'VIRTUAL', 'MIXTA')),
    CONSTRAINT events_nombre_valido
        CHECK (length(btrim(nombre)) > 0),
    CONSTRAINT events_tema_valido
        CHECK (length(btrim(tema_principal)) > 0),
    CONSTRAINT events_tipo_valido
        CHECK (length(btrim(tipo)) > 0)
)
SQL);

        DB::statement(
            'CREATE INDEX events_creador_idx ' .
            'ON institutional.events (creado_por_usuario_id)'
        );

        DB::statement(
            'CREATE INDEX events_estado_fecha_idx ' .
            'ON institutional.events (estado, fecha_inicio)'
        );

        DB::statement(<<<'SQL'
CREATE TABLE institutional.event_participants (
    id_participante uuid NOT NULL DEFAULT gen_random_uuid(),
    tipo_vinculo varchar(10) NOT NULL,
    id_persona uuid,
    nombre_completo varchar(250),
    tipo_identificacion varchar(80),
    numero_identificacion varchar(120),
    email varchar(254),
    telefono varchar(40),
    area varchar(150),
    cargo varchar(150),
    organizacion_origen varchar(250),
    habilitacion varchar(20) NOT NULL DEFAULT 'APTO',
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT event_participants_pkey
        PRIMARY KEY (id_participante),
    CONSTRAINT event_participants_id_persona_fkey
        FOREIGN KEY (id_persona)
        REFERENCES institutional.persons(id_persona)
        ON DELETE RESTRICT,
    CONSTRAINT event_participants_habilitacion_chk
        CHECK (habilitacion IN ('APTO', 'RESTRINGIDO')),
    CONSTRAINT event_participants_vinculo_chk
        CHECK (tipo_vinculo IN ('INTERNO', 'EXTERNO')),
    CONSTRAINT event_participants_identidad_chk
        CHECK (
            (tipo_vinculo = 'INTERNO' AND id_persona IS NOT NULL)
            OR (
                tipo_vinculo = 'EXTERNO'
                AND id_persona IS NULL
                AND nombre_completo IS NOT NULL
                AND length(btrim(nombre_completo)) > 0
                AND tipo_identificacion IS NOT NULL
                AND length(btrim(tipo_identificacion)) > 0
                AND numero_identificacion IS NOT NULL
                AND length(btrim(numero_identificacion)) > 0
            )
        )
)
SQL);

        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX event_participants_persona_uidx
ON institutional.event_participants (id_persona)
WHERE id_persona IS NOT NULL
SQL);

        DB::statement(<<<'SQL'
CREATE TABLE institutional.event_registrations (
    id_inscripcion uuid NOT NULL DEFAULT gen_random_uuid(),
    id_evento uuid NOT NULL,
    id_participante uuid NOT NULL,
    fecha_registro timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    via_inscripcion varchar(20) NOT NULL,
    estado varchar(20) NOT NULL DEFAULT 'REGISTRADA',
    rol_evento varchar(30) NOT NULL DEFAULT 'ASISTENTE',
    requerimientos_especiales text,
    autorizaciones jsonb NOT NULL DEFAULT '{}'::jsonb,
    registrado_por_usuario_id bigint,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT event_registrations_pkey
        PRIMARY KEY (id_inscripcion),
    CONSTRAINT event_registrations_unica
        UNIQUE (id_evento, id_participante),
    CONSTRAINT event_registrations_id_evento_fkey
        FOREIGN KEY (id_evento)
        REFERENCES institutional.events(id_evento)
        ON DELETE RESTRICT,
    CONSTRAINT event_registrations_id_participante_fkey
        FOREIGN KEY (id_participante)
        REFERENCES institutional.event_participants(id_participante)
        ON DELETE RESTRICT,
    CONSTRAINT event_registrations_registrado_por_usuario_id_fkey
        FOREIGN KEY (registrado_por_usuario_id)
        REFERENCES system.users(id)
        ON DELETE RESTRICT,
    CONSTRAINT event_registrations_autorizaciones_chk
        CHECK (jsonb_typeof(autorizaciones) = 'object'),
    CONSTRAINT event_registrations_estado_chk
        CHECK (estado IN (
            'REGISTRADA', 'CONFIRMADA',
            'LISTA_ESPERA', 'CANCELADA'
        )),
    CONSTRAINT event_registrations_rol_chk
        CHECK (rol_evento IN (
            'ASISTENTE', 'INVITADO_ESPECIAL',
            'PONENTE', 'STAFF'
        )),
    CONSTRAINT event_registrations_via_chk
        CHECK (via_inscripcion IN (
            'AUTOSERVICIO', 'INVITACION', 'LISTA_ESPECIAL'
        ))
)
SQL);

        DB::statement(<<<'SQL'
CREATE INDEX event_registrations_evento_estado_idx
ON institutional.event_registrations (id_evento, estado)
SQL);

        DB::statement(<<<'SQL'
CREATE INDEX event_registrations_participante_idx
ON institutional.event_registrations (id_participante)
SQL);

        DB::statement(<<<'SQL'
CREATE TABLE institutional.event_registration_qr (
    id_inscripcion uuid NOT NULL,
    uid_qr uuid NOT NULL DEFAULT gen_random_uuid(),
    fecha_emision timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    caduca_en timestamptz NOT NULL,
    estado varchar(15) NOT NULL DEFAULT 'ACTIVO',
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT event_registration_qr_pkey
        PRIMARY KEY (id_inscripcion),
    CONSTRAINT event_registration_qr_uid_qr_key
        UNIQUE (uid_qr),
    CONSTRAINT event_registration_qr_id_inscripcion_fkey
        FOREIGN KEY (id_inscripcion)
        REFERENCES institutional.event_registrations(id_inscripcion)
        ON DELETE RESTRICT,
    CONSTRAINT event_registration_qr_caducidad_chk
        CHECK (caduca_en > fecha_emision),
    CONSTRAINT event_registration_qr_estado_chk
        CHECK (estado IN ('ACTIVO', 'USADO', 'REVOCADO'))
)
SQL);

        DB::statement(<<<'SQL'
CREATE TABLE institutional.event_entries (
    id_entrada uuid NOT NULL DEFAULT gen_random_uuid(),
    id_inscripcion uuid NOT NULL,
    registrado_por_usuario_id bigint NOT NULL,
    fecha_entrada timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT event_entries_pkey PRIMARY KEY (id_entrada),
    CONSTRAINT event_entries_inscripcion_unica
        UNIQUE (id_inscripcion),
    CONSTRAINT event_entries_inscripcion_fkey
        FOREIGN KEY (id_inscripcion)
        REFERENCES institutional.event_registrations(id_inscripcion)
        ON DELETE RESTRICT,
    CONSTRAINT event_entries_operador_fkey
        FOREIGN KEY (registrado_por_usuario_id)
        REFERENCES system.users(id)
        ON DELETE RESTRICT
)
SQL);

        // Los privilegios siguen el contrato real de SIGA-C2,
        // sin fijar el nombre del rol de aplicacion.
        $quotedRole = '"' . $appRole . '"';

        foreach ([
            'institutional.events',
            'institutional.event_participants',
            'institutional.event_registrations',
            'institutional.event_registration_qr',
        ] as $table) {
            DB::statement(
                'GRANT SELECT, INSERT, UPDATE ON ' .
                $table . ' TO ' . $quotedRole
            );
        }

        DB::statement(
            'GRANT SELECT, INSERT ON institutional.event_entries TO ' .
            $quotedRole
        );

        $this->verifyExistingTables();
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Los datos y registros de Eventos no admiten eliminacion automatica.'
        );
    }
};