<?php

namespace App\Http\Controllers\Api;

use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class WorkforceMemberController
{
    private function members(): Builder
    {
        return DB::table('institutional.workforce_members as w')
            ->join(
                'institutional.persons as p',
                'p.id_persona',
                '=',
                'w.id_persona'
            )
            ->select([
                'w.id_personal',
                'w.id_persona',
                'w.numero_personal',
                'w.fecha_incorporacion',
                'w.estatus_laboral',
                'w.fecha_baja',
                'w.created_at',
                'p.num_expediente',
                'p.nombres',
                'p.apellido_paterno',
                'p.apellido_materno',
                'p.estatus as estatus_persona',
            ]);
    }

    private function searchPerson(
        Builder $query,
        string $term,
        bool $includePersonnelNumber = false
    ): void {
        $query->where(function (Builder $q) use (
            $term,
            $includePersonnelNumber
        ) {
            $q->whereRaw(
                "strpos(
                    lower(concat_ws(
                        ' ',
                        p.nombres,
                        p.apellido_paterno,
                        p.apellido_materno
                    )),
                    lower(CAST(? AS text))
                ) > 0",
                [$term]
            )->orWhereRaw(
                'strpos(
                    lower(p.num_expediente),
                    lower(CAST(? AS text))
                ) > 0',
                [$term]
            );

            if ($includePersonnelNumber) {
                $q->orWhereRaw(
                    'strpos(
                        lower(w.numero_personal),
                        lower(CAST(? AS text))
                    ) > 0',
                    [$term]
                );
            }
        });
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'estatus_laboral' => [
                'nullable',
                Rule::in(['ACTIVO', 'BAJA']),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $this->members();

        $term = trim($filters['buscar'] ?? '');

        if ($term !== '') {
            $this->searchPerson($query, $term, true);
        }

        if (!empty($filters['estatus_laboral'])) {
            $query->where(
                'w.estatus_laboral',
                $filters['estatus_laboral']
            );
        }

        return response()->json(
            $query
                ->orderBy('p.apellido_paterno')
                ->orderBy('p.apellido_materno')
                ->orderBy('p.nombres')
                ->orderBy('w.id_personal')
                ->paginate(20)
        );
    }

    public function availablePersons(
        Request $request
    ): JsonResponse {
        $filters = $request->validate([
            'buscar' => ['required', 'string', 'min:2', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $term = trim($filters['buscar']);

        if (mb_strlen($term) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'buscar' => [
                    'Introduce al menos dos caracteres.',
                ],
            ]);
        }

        $query = DB::table('institutional.persons as p')
            ->select([
                'p.id_persona',
                'p.num_expediente',
                'p.nombres',
                'p.apellido_paterno',
                'p.apellido_materno',
            ])
            ->where('p.estatus', 'ACTIVO')
            ->whereNotExists(
                fn (Builder $q) => $q
                    ->selectRaw('1')
                    ->from('institutional.workforce_members as w')
                    ->whereColumn('w.id_persona', 'p.id_persona')
            );

        $this->searchPerson($query, $term);

        return response()->json(
            $query
                ->orderBy('p.apellido_paterno')
                ->orderBy('p.apellido_materno')
                ->orderBy('p.nombres')
                ->orderBy('p.id_persona')
                ->paginate(20)
        );
    }

    public function show(string $personal): JsonResponse
    {
        $member = $this->members()
            ->where('w.id_personal', $personal)
            ->first();

        abort_if($member === null, 404, 'Personal no encontrado.');

        return response()->json(['data' => $member]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $request->user();

        abort_unless(app(AccountModelType::class)->acceptsActor($actor), 401);

        $number = $request->input('numero_personal');

        if (is_string($number)) {
            $request->merge([
                'numero_personal' => mb_strtoupper(
                    trim($number),
                    'UTF-8'
                ),
            ]);
        }

        $data = $request->validate([
            'id_persona' => ['required', 'uuid'],
            'numero_personal' => [
                'required',
                'string',
                'max:64',
                'regex:/\A[^\s\p{C}](?:[^\p{C}]*[^\s\p{C}])?\z/u',
            ],
            'fecha_incorporacion' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:' .
                    now('America/Mexico_City')->toDateString(),
            ],
            'id_personal' => ['prohibited'],
            'estatus_laboral' => ['prohibited'],
            'fecha_baja' => ['prohibited'],
            'creado_por_usuario_id' => ['prohibited'],
            'actualizado_por_usuario_id' => ['prohibited'],
        ]);

        try {
            $member = DB::transaction(function () use (
                $actor,
                $data
            ) {
                $person = DB::table('institutional.persons')
                    ->where('id_persona', $data['id_persona'])
                    ->lockForUpdate()
                    ->first(['id_persona', 'estatus']);

                abort_if(
                    $person === null,
                    404,
                    'Persona no encontrada.'
                );

                abort_unless(
                    $person->estatus === 'ACTIVO',
                    422,
                    'La Persona debe estar activa.'
                );

                abort_if(
                    DB::table('institutional.workforce_members')
                        ->where('id_persona', $person->id_persona)
                        ->exists(),
                    409,
                    'La Persona ya pertenece al registro laboral.'
                );

                abort_if(
                    DB::table('institutional.workforce_members')
                        ->where(
                            'numero_personal',
                            $data['numero_personal']
                        )
                        ->exists(),
                    409,
                    'El numero de personal ya existe.'
                );

                $id = DB::table('institutional.workforce_members')
                    ->insertGetId([
                        'id_persona' => $person->id_persona,
                        'numero_personal' => $data['numero_personal'],
                        'fecha_incorporacion' => $data['fecha_incorporacion'],
                        'creado_por_usuario_id' => $actor->accountKey(),
                    ], 'id_personal');

                DB::table('system.activities')->insert([
                    'id_usuario' => $actor->accountKey(),
                    'entidad' => 'ESTADO_FUERZA',
                    'id_entidad' => (string) $id,
                    'accion' => 'CREACION',
                    'datos_anteriores' => null,
                    'datos_nuevos' => json_encode([
                        'id_persona' => $person->id_persona,
                        'numero_personal' => $data['numero_personal'],
                        'fecha_incorporacion' => $data['fecha_incorporacion'],
                        'estatus_laboral' => 'ACTIVO',
                    ], JSON_THROW_ON_ERROR),
                    'campos_modificados' => json_encode([
                        'id_persona',
                        'numero_personal',
                        'fecha_incorporacion',
                        'estatus_laboral',
                    ], JSON_THROW_ON_ERROR),
                ]);

                $record = $this->members()
                    ->where('w.id_personal', $id)
                    ->first();

                if ($record === null) {
                    throw new \RuntimeException(
                        'No se pudo recuperar el registro laboral.'
                    );
                }

                return $record;
            }, 3);

        } catch (QueryException $e) {

            $state = (string) (
                $e->errorInfo[0] ?? $e->getCode()
            );

            if (
                $state === '23505'
                && (
                    str_contains(
                        $e->getMessage(),
                        'workforce_members_person_unique'
                    )
                    || str_contains(
                        $e->getMessage(),
                        'workforce_members_number_unique'
                    )
                )
            ) {
                return response()->json([
                    'message' => 'Registro laboral duplicado.',
                ], 409);
            }

            throw $e;
        }

        return response()->json([
            'data' => $member,
        ], 201);
    }
}
