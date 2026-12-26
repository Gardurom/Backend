<?php

namespace Tests\Functional\Auth;

use App\Actions\User\CreateUser;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Tests\Functional\FunctionalTestCase;

class CreateUserActionTest extends FunctionalTestCase
{
    public function test_crea_usuario_vinculado_a_persona_existente(): void
    {
        $personId = (string) $this->db
            ->table('institutional.persons')
            ->insertGetId(
                [
                    'nombres' => 'MARIA',
                    'apellido_paterno' => 'LOPEZ',
                    'apellido_materno' => 'PEREZ',
                ],
                'id_persona'
            );

        $user = ($this->createUserForFixture($personId))->execute(
            $personId,
            ' Maria.Login@SIGA.TEST ',
            'ClaveSegura123!'
        );

        self::assertSame(
            $personId,
            (string) $user->id_persona
        );

        self::assertSame(
            'MARIA LOPEZ PEREZ',
            $user->name
        );

        self::assertSame(
            'maria.login@siga.test',
            $user->email
        );

        self::assertTrue(
            Hash::check(
                'ClaveSegura123!',
                $user->password
            )
        );

        self::assertNotSame(
            'ClaveSegura123!',
            $user->password
        );
    }

    public function test_rechaza_persona_inexistente(): void
    {
        $this->expectException(
            ModelNotFoundException::class
        );

        ($this->createUserForFixture('01900000-0000-7000-8000-000000000001'))->execute(
            '01900000-0000-7000-8000-000000000001',
            'missing.person@siga.test',
            'ClaveSegura123!'
        );
    }

    public function test_rechaza_segunda_cuenta_para_misma_persona(): void
    {
        $personId = (string) $this->db
            ->table('institutional.persons')
            ->insertGetId(
                [
                    'nombres' => 'PERSONA CUENTA UNICA',
                    'apellido_paterno' => 'PRUEBA',
                ],
                'id_persona'
            );

        $action = $this->createUserForFixture($personId);

        $action->execute(
            $personId,
            'primera.cuenta@siga.test',
            'ClaveSegura123!'
        );

        try {
            $action->execute(
                $personId,
                'segunda.cuenta@siga.test',
                'OtraClaveSegura456!'
            );
        } catch (QueryException $error) {
            self::assertSame(
                '23505',
                $error->getCode()
            );

            return;
        }

        self::fail(
            'Una Persona no debe tener dos cuentas.'
        );
    }

    public function test_rechaza_correo_de_acceso_duplicado(): void
    {
        $firstPersonId = (string) $this->db
            ->table('institutional.persons')
            ->insertGetId(
                [
                    'nombres' => 'PRIMERA PERSONA',
                    'apellido_paterno' => 'PRUEBA',
                ],
                'id_persona'
            );

        $secondPersonId = (string) $this->db
            ->table('institutional.persons')
            ->insertGetId(
                [
                    'nombres' => 'SEGUNDA PERSONA',
                    'apellido_paterno' => 'PRUEBA',
                ],
                'id_persona'
            );

        $action = $this->createUserForFixture($firstPersonId, $secondPersonId);

        $action->execute(
            $firstPersonId,
            'cuenta.unica@siga.test',
            'ClaveSegura123!'
        );

        try {
            $action->execute(
                $secondPersonId,
                'CUENTA.UNICA@SIGA.TEST',
                'OtraClaveSegura456!'
            );
        } catch (QueryException $error) {
            self::assertSame(
                '23505',
                $error->getCode()
            );

            return;
        }

        self::fail(
            'El correo de acceso normalizado no debe repetirse.'
        );
    }

    public function test_usuario_creado_puede_autenticarse(): void
    {
        $personId = (string) $this->db
            ->table('institutional.persons')
            ->insertGetId(
                [
                    'nombres' => 'PERSONA LOGIN',
                    'apellido_paterno' => 'PRUEBA',
                ],
                'id_persona'
            );

        $user = ($this->createUserForFixture($personId))->execute(
            $personId,
            'login.creado@siga.test',
            'ClaveSegura123!'
        );

        self::assertTrue(
            auth()->attempt([
                'email' => $user->email,
                'password' => 'ClaveSegura123!',
            ])
        );

        self::assertSame(
            $user->id,
            auth()->id()
        );
    }

    private function createUserForFixture(string ...$personIds): CreateUser
    {
        \Tests\Functional\FunctionalExecutionGuard::assertSafeToRun();

        if (
            PHP_SAPI !== 'cli'
            || !$this->app->environment('installation')
            || $this->db->transactionLevel() < 1
            || $this->db->getDriverName() !== 'pgsql'
            || $this->db !== \Illuminate\Support\Facades\DB::connection()
        ) {
            throw new \LogicException('ALTA_PRUEBA_CONTEXTO_INVALIDO');
        }

        $database = $this->db
            ->selectOne('select current_database() as nombre')
            ->nombre;

        if (
            !is_string($database)
            || $database === ''
            || strtolower($database) === 'siga'
        ) {
            throw new \LogicException('ALTA_PRUEBA_BASE_NO_AISLADA');
        }

        $authorization = new class($personIds) implements
            \App\Modules\AltaCuenta\Application\PublicApi\AccountCreationAuthorization
        {
            public function __construct(
                private readonly array $personIds
            ) {}

            public function authorize(
                string $personId,
                ?int $actorId
            ): void {
                \Tests\Functional\FunctionalExecutionGuard::assertSafeToRun();

                if (
                    $actorId !== null
                    || !in_array($personId, $this->personIds, true)
                ) {
                    throw new \Illuminate\Auth\Access\AuthorizationException();
                }
            }
        };

        $reader = $this->app->makeWith(
            \App\Modules\Personas\Infrastructure\EloquentAccountCreationPersonReader::class,
            ['authorization' => $authorization]
        );

        return $this->app->makeWith(
            CreateUser::class,
            ['people' => $reader]
        );
    }
}