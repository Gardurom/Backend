<?php

declare(strict_types=1);

namespace App\Modules\Personas\Infrastructure;

use App\Actions\Persona\FindPersonRegistrationOrigin;
use App\Models\Person;
use App\Modules\AltaCuenta\Application\PublicApi\AvailableAccountPersons;

final class EloquentAvailableAccountPersons implements AvailableAccountPersons
{
    public function __construct(
        private readonly FindPersonRegistrationOrigin $findOrigin
    ) {
    }

    public function search(array $validated): array
    {
        $findOrigin = $this->findOrigin;

        $buscar = trim($validated['buscar'] ?? '');
        $persona = trim($validated['persona'] ?? '');
        $expediente = trim($validated['expediente'] ?? '');
        $fechaRegistro = $validated['fecha_registro'] ?? null;
        $formaRegistro = $validated['forma_registro'] ?? null;

        $persons = Person::query()
            ->select([
                'id_persona',
                'num_expediente',
                'nombres',
                'apellido_paterno',
                'apellido_materno',
                'estatus',
            ])
            ->whereDoesntHave('user')
            ->where('estatus', 'ACTIVO')
            ->when($persona !== '', function ($query) use ($persona) {
                $query->whereRaw(
                    "concat_ws(' ', nombres, apellido_paterno, apellido_materno) ILIKE ?",
                    ['%'.$persona.'%']
                );
            })
            ->when($expediente !== '', function ($query) use ($expediente) {
                $query->where('num_expediente', 'ilike', '%'.$expediente.'%');
            })
            ->when($fechaRegistro !== null, function ($query) use ($fechaRegistro) {
                $query->whereRaw(
                    "(created_at AT TIME ZONE 'America/Mexico_City')::date = ?::date",
                    [$fechaRegistro]
                );
            })
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $texto = '%'.$buscar.'%';

                    $q->where('nombres', 'ilike', $texto)
                        ->orWhere('apellido_paterno', 'ilike', $texto)
                        ->orWhere('apellido_materno', 'ilike', $texto)
                        ->orWhereRaw(
                            'CAST(num_expediente AS TEXT) ILIKE ?',
                            [$texto]
                        );
                });
            })
            ->when($formaRegistro !== null, function ($query) use ($formaRegistro) {
                $query->whereRaw(<<<'SQL'
                    (
                        CASE
                            WHEN (
                                SELECT COUNT(*)
                                FROM system.import_rows AS r
                                JOIN system.import_batches AS b
                                    ON b.id = r.import_batch_id
                                WHERE b.import_type = 'PERSONAS'
                                    AND r.status = 'PROCESSED'
                                    AND r.result_data ->> 'id_persona'
                                        = institutional.persons.id_persona::text
                            ) = 1
                            AND COALESCE((
                                SELECT a.datos_nuevos::jsonb ->> 'origen_registro'
                                FROM system.activities AS a
                                WHERE a.entidad = 'PERSONA'
                                    AND a.id_entidad::text
                                        = institutional.persons.id_persona::text
                                    AND a.accion = 'CREACION'
                                ORDER BY a.id_actividad
                                LIMIT 1
                            ), '') <> 'INDIVIDUAL'
                                THEN 'MASIVO'
                            WHEN (
                                SELECT COUNT(*)
                                FROM system.import_rows AS r
                                JOIN system.import_batches AS b
                                    ON b.id = r.import_batch_id
                                WHERE b.import_type = 'PERSONAS'
                                    AND r.status = 'PROCESSED'
                                    AND r.result_data ->> 'id_persona'
                                        = institutional.persons.id_persona::text
                            ) = 0
                            AND (
                                SELECT a.datos_nuevos::jsonb ->> 'origen_registro'
                                FROM system.activities AS a
                                WHERE a.entidad = 'PERSONA'
                                    AND a.id_entidad::text
                                        = institutional.persons.id_persona::text
                                    AND a.accion = 'CREACION'
                                ORDER BY a.id_actividad
                                LIMIT 1
                            ) = 'INDIVIDUAL'
                                THEN 'INDIVIDUAL'
                            ELSE 'NO_DETERMINADO'
                        END
                    ) = ?
                SQL, [$formaRegistro]);
            })
            ->orderBy('num_expediente')
            ->paginate(20);

        $data = array_map(
            function (Person $person) use ($findOrigin): array {
                $origin = $findOrigin->execute($person->id_persona);

                return array_merge($person->toArray(), [
                    'fecha_registro' => $origin['fecha_registro'],
                    'forma_registro' => $origin['forma_registro'],
                ]);
            },
            $persons->items()
        );

        return [
            'data' => $data,
            'meta' => [
                'current_page' => $persons->currentPage(),
                'per_page' => $persons->perPage(),
                'last_page' => $persons->lastPage(),
                'total' => $persons->total(),
            ],
        ];
    }
}
