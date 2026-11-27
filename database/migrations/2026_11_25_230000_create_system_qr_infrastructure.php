<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection();

        if ($db->getDatabaseName() !== 'siga') {
            throw new RuntimeException('La base institucional debe ser siga.');
        }

        $appRole = getenv('SIGA_APP_DB_ROLE');

        if (
            !is_string($appRole) ||
            !preg_match('/^[a-z][a-z0-9_]*$/', $appRole)
        ) {
            throw new RuntimeException(
                'Definir SIGA_APP_DB_ROLE con el rol PostgreSQL de la aplicacion.'
            );
        }

        $roleExists = DB::selectOne(
            'SELECT EXISTS(SELECT 1 FROM pg_roles WHERE rolname = ?) AS existe',
            [$appRole]
        );

        if (!$roleExists || !$roleExists->existe) {
            throw new RuntimeException('El rol de aplicacion no existe.');
        }

        $existing = DB::selectOne(<<<'SQL'
SELECT
  to_regclass('system.user_qr_codes') IS NOT NULL AS codigos,
  to_regclass('system.qr_read_log') IS NOT NULL AS bitacora,
  to_regclass('system.users') IS NOT NULL AS usuarios
SQL);

        if (!$existing || !$existing->usuarios) {
            throw new RuntimeException('Falta system.users.');
        }

        if ($existing->codigos && $existing->bitacora) {
            // Base con QR ya instalado: no recrear ni alterar tablas.
            // Verificar al menos las claves de identidad principales.
            $checks = DB::selectOne(<<<'SQL'
SELECT
  EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conrelid = 'system.user_qr_codes'::regclass
      AND conname = 'user_qr_codes_pkey'
      AND contype = 'p'
  ) AS clave_usuario,
  EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conrelid = 'system.user_qr_codes'::regclass
      AND conname = 'user_qr_codes_uid_qr_key'
      AND contype = 'u'
  ) AS uid_unico,
  EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conrelid = 'system.qr_read_log'::regclass
      AND conname = 'qr_read_log_pkey'
      AND contype = 'p'
  ) AS bitacora_clave
SQL);

            if (
                !$checks ||
                !$checks->clave_usuario ||
                !$checks->uid_unico ||
                !$checks->bitacora_clave
            ) {
                throw new RuntimeException(
                    'Las tablas QR existentes no cumplen las claves esperadas.'
                );
            }

            return;
        }

        if ($existing->codigos || $existing->bitacora) {
            throw new RuntimeException(
                'Infraestructura QR parcial; requiere conciliacion sin duplicar.'
            );
        }

        $identity = DB::selectOne(<<<'SQL'
SELECT
  (SELECT rolsuper FROM pg_roles WHERE rolname = current_user) AS superusuario,
  has_schema_privilege(current_user, 'system', 'CREATE') AS puede_crear
SQL);

        if (
            !$identity ||
            (!$identity->superusuario && !$identity->puede_crear)
        ) {
            throw new RuntimeException(
                'La conexion de migracion requiere privilegios administrativos.'
            );
        }

        // El framework ejecuta la migracion bajo su transaccion
        // en PostgreSQL. No ejecutar esta migracion con el usuario web.
        DB::statement(<<<'SQL'
CREATE TABLE system.user_qr_codes (
    user_id bigint NOT NULL,
    uid_qr uuid NOT NULL,
    created_at timestamp without time zone NOT NULL
        DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone NOT NULL
        DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT user_qr_codes_pkey PRIMARY KEY (user_id),
    CONSTRAINT user_qr_codes_uid_qr_key UNIQUE (uid_qr),
    CONSTRAINT user_qr_codes_user_id_fkey
        FOREIGN KEY (user_id)
        REFERENCES system.users(id)
        ON DELETE CASCADE
)
SQL);

        DB::statement(<<<'SQL'
CREATE TABLE system.qr_read_log (
    id bigint GENERATED ALWAYS AS IDENTITY NOT NULL,
    uid_qr uuid NOT NULL,
    usuario_leido_id bigint NOT NULL,
    usuario_lector_id bigint NOT NULL,
    dispositivo varchar(500) NOT NULL,
    latitud double precision NULL,
    longitud double precision NULL,
    leido_en timestamp with time zone NOT NULL
        DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT qr_read_log_pkey PRIMARY KEY (id),
    CONSTRAINT qr_read_log_usuario_leido_id_fkey
        FOREIGN KEY (usuario_leido_id)
        REFERENCES system.users(id),
    CONSTRAINT qr_read_log_usuario_lector_id_fkey
        FOREIGN KEY (usuario_lector_id)
        REFERENCES system.users(id)
)
SQL);

        DB::statement(<<<'SQL'
CREATE INDEX qr_read_log_leido_en_idx
    ON system.qr_read_log (leido_en DESC)
SQL);

        DB::statement(<<<'SQL'
CREATE INDEX qr_read_log_usuario_idx
    ON system.qr_read_log (usuario_leido_id, leido_en DESC)
SQL);

        // El rol de aplicacion se suministra al despliegue.
        // Escapado y validado antes de usarlo como identificador.
        $quotedRole = '"' . $appRole . '"';

        DB::statement(
            'GRANT SELECT, INSERT ON system.user_qr_codes TO ' . $quotedRole
        );

        DB::statement(
            'GRANT SELECT, INSERT ON system.qr_read_log TO ' . $quotedRole
        );
    }

    public function down(): void
    {
        // Proteger historial y lecturas institucionales.
        throw new RuntimeException(
            'La infraestructura QR no admite eliminacion automatica.'
        );
    }
};