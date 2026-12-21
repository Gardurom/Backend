<?php
declare(strict_types=1);

namespace Tests\Unit\Modules\Aspirantes;

use App\Actions\Persona\RegisterPerson;
use App\Actions\Persona\UpdatePerson;
use App\Authorization\PermissionResolver;
use App\Importing\ImportSourceRow;
use App\Importing\InvalidXlsxImportSource;
use App\Importing\Readers\XlsxImportSourceReader;
use App\Models\Person;
use App\Models\User;
use App\Modules\Acceso\Application\PublicApi\UserQueryContract;
use App\Modules\Acceso\Infrastructure\CurrentActorRevalidation;
use App\Modules\Importacion\Application\PublicApi\InvalidXlsxSource;
use App\Modules\Importacion\Infrastructure\InstitutionalXlsxReader;
use App\Modules\Personas\Application\PublicApi\AdmissionIdentityData;
use App\Modules\Personas\Infrastructure\AdmissionPersonAdapter;
use Generator;
use Illuminate\Database\Connection;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AdmissionSharedContractsTest extends TestCase
{
    private function identity(?int $id): UserQueryContract
    {
        $mock = $this->createStub(UserQueryContract::class);
        $mock->method('currentUserId')->willReturn($id);
        return $mock;
    }

    public function testAccessRejectsMismatchedActorAndEmptyPermissionListWithoutLookup(): void
    {
        $service = new CurrentActorRevalidation(
            $this->identity(9902), $this->createStub(PermissionResolver::class),
            static function (): never { throw new RuntimeException('Unexpected lookup'); },
            static fn (): bool => false
        );
        self::assertFalse($service->allowsFresh(9903, 'aspirantes.aceptar_entregas'));
        self::assertFalse($service->allowsFresh(9902));
        self::assertFalse($service->allowsFresh(9902, ' '));
    }

    public function testAccessRequeriesAndDeniesIneligibleActor(): void
    {
        $actor = $this->createStub(User::class);
        $actor->method('getKey')->willReturn(9902);
        $resolver = $this->createMock(PermissionResolver::class);
        $resolver->expects(self::never())->method('allows');
        $lookups = 0;
        $service = new CurrentActorRevalidation(
            $this->identity(9902), $resolver,
            static function (int $id) use ($actor, &$lookups): User {
                self::assertSame(9902, $id);
                ++$lookups;
                return $actor;
            },
            static fn (): bool => false
        );
        self::assertFalse($service->allowsFresh(9902, 'aspirantes.aceptar_entregas'));
        self::assertFalse($service->allowsFresh(9902, 'aspirantes.aceptar_entregas'));
        self::assertSame(2, $lookups);
    }

    public function testAccessRequiresAllPermissions(): void
    {
        $actor = $this->createStub(User::class);
        $actor->method('getKey')->willReturn(9902);
        $resolver = $this->createMock(PermissionResolver::class);
        $resolver->expects(self::exactly(4))->method('allows')
            ->willReturnOnConsecutiveCalls(true, true, true, false);
        $service = new CurrentActorRevalidation(
            $this->identity(9902), $resolver,
            static fn (): User => $actor, static fn (): bool => true
        );
        self::assertTrue($service->allowsFresh(9902, 'aspirantes.aceptar_entregas', 'aspirantes.consultar_recepcion'));
        self::assertFalse($service->allowsFresh(9902, 'aspirantes.aceptar_entregas', 'aspirantes.consultar_recepcion'));
    }

    private function person(): Person
    {
        $person = $this->createStub(Person::class);
        $person->method('getKey')->willReturn('00000000-0000-4000-8000-000000000001');
        $person->method('__get')->willReturnCallback(static fn ($name) => [
            'num_expediente'=>'2026-00000001','estatus'=>'ACTIVO',
            'curp'=>'FICTICIO','rfc'=>'FICTICIO','nombres'=>'PRUEBA',
            'apellido_paterno'=>'FICTICIA','apellido_materno'=>'LAB',
            'correo_personal'=>'fixture@example.test',
        ][$name] ?? null);
        return $person;
    }

    public function testPersonRegistrationAndEmailDelegateOnlyApprovedFields(): void
    {
        $db = $this->createStub(Connection::class);
        $db->method('transactionLevel')->willReturn(1);
        $person = $this->person();
        $id = (string) $person->getKey();
        $register = $this->createMock(RegisterPerson::class);
        $register->expects(self::once())->method('execute')->with(9902, [
            'curp'=>'FICTICIO','rfc'=>'FICTICIO','nombres'=>'PRUEBA',
            'apellido_paterno'=>'FICTICIA','apellido_materno'=>'LAB',
            'correo_personal'=>'fixture@example.test',
        ], 'MASIVO')->willReturn($person);
        $update = $this->createMock(UpdatePerson::class);
        $update->expects(self::once())->method('execute')->with(9902, $id, [
            'correo_personal'=>'fixture@example.test',
        ])->willReturn($person);
        $adapter = new AdmissionPersonAdapter($db, $register, $update,
            static fn (int $userId): bool => $userId === 9902,
            static function (string $key) use ($person, $id): Person {
                self::assertSame($id, $key);
                return $person;
            });
        $ref = $adapter->register(9902, new AdmissionIdentityData(
            'FICTICIO','FICTICIO','PRUEBA','FICTICIA','LAB','fixture@example.test'
        ));
        self::assertSame($id, $ref->personId);
        self::assertSame('ACTIVO', $ref->estatus);
        self::assertSame($id, $adapter->requireForAcceptance(9902, $id)->personId);
        self::assertSame('fixture@example.test', $adapter->updatePersonalEmail(9902, $id, 'fixture@example.test')->correoPersonal);
    }

    public function testPersonDeniesBeforeLookup(): void
    {
        $adapter = new AdmissionPersonAdapter(
            $this->createStub(Connection::class),
            $this->createStub(RegisterPerson::class), $this->createStub(UpdatePerson::class),
            static fn (): bool => false,
            static function (): never { throw new RuntimeException('Unexpected lookup'); }
        );
        $this->expectExceptionMessage('ACEPTACION_NO_AUTORIZADA');
        $adapter->requireForAcceptance(9902, 'fixture');
    }

    public function testPersonRequiresExistingTransaction(): void
    {
        $db = $this->createStub(Connection::class);
        $db->method('transactionLevel')->willReturn(0);
        $adapter = new AdmissionPersonAdapter($db,
            $this->createStub(RegisterPerson::class), $this->createStub(UpdatePerson::class),
            static fn (): bool => true,
            static function (): never { throw new RuntimeException('Unexpected lookup'); }
        );
        $this->expectExceptionMessage('ACEPTACION_REQUIERE_REVISION');
        $adapter->requireForAcceptance(9902, 'fixture');
    }

    public function testReaderPreservesOrderValuesAndTypes(): void
    {
        $reader = $this->createMock(XlsxImportSourceReader::class);
        $reader->expects(self::once())->method('read')->with('fiction.xlsx', null, null)
            ->willReturn((static function (): Generator {
                yield 7 => new ImportSourceRow(2, ['Folio'=>'0001','Valor'=>null,'Numero'=>7]);
                yield 9 => new ImportSourceRow(4, ['Folio'=>'0002','Valor'=>false,'Numero'=>1.5]);
            })());
        $rows = iterator_to_array((new InstitutionalXlsxReader($reader))->read('fiction.xlsx'));
        self::assertSame([7,9], array_keys($rows));
        self::assertSame(2, $rows[7]->rowNumber);
        self::assertSame(['Folio'=>'0001','Valor'=>null,'Numero'=>7], $rows[7]->rawData);
        self::assertSame(['Folio'=>'0002','Valor'=>false,'Numero'=>1.5], $rows[9]->rawData);
    }

    public function testReaderPreservesDeferredFailureAndCause(): void
    {
        $error = new InvalidXlsxImportSource('Celda no textual en fila 2, columna A.');
        $reader = $this->createStub(XlsxImportSourceReader::class);
        $reader->method('read')->willReturn((static function () use ($error): Generator {
            yield new ImportSourceRow(2, ['Folio'=>'0001']);
            throw $error;
        })());
        try {
            iterator_to_array((new InstitutionalXlsxReader($reader))->read('fiction.xlsx'));
            self::fail('Error expected');
        } catch (InvalidXlsxSource $out) {
            self::assertSame($error->getMessage(), $out->getMessage());
            self::assertSame($error, $out->getPrevious());
        }
    }
}
