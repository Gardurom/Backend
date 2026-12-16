<?php

namespace App\Http\Controllers\Api;

use App\Authorization\PermissionResolver;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class AcademicCadetDirectoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 401);

        $permissions = app(PermissionResolver::class);

        foreach ([
            'personas.ver',
            'academico.organizacion.ver',
            'academico.participantes.ver',
        ] as $permission) {
            abort_unless(
                $permissions->allows($actor, $permission),
                403
            );
        }

        $canUsers = $permissions->allows($actor, 'usuarios.ver');

        $canProfiles = $canUsers
            && $permissions->allows($actor, 'perfiles.ver');

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'id_cohorte' => ['nullable', 'uuid'],
            'id_grupo' => ['nullable', 'uuid'],
            'estado_acceso' => [
                'nullable',
                Rule::in([
                    'PENDIENTE',
                    'HABILITADO',
                    'DESHABILITADO',
                    'SIN_USUARIO',
                ]),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        if (!empty($filters['estado_acceso'])) {
            abort_unless($canUsers, 403);
        }

        $query = DB::table('institutional.academic_incorporations as i')
            ->join(
                'institutional.academic_participants as a',
                'a.id_participante',
                '=',
                'i.id_participante'
            )
            ->join(
                'institutional.persons as pe',
                'pe.id_persona',
                '=',
                'a.id_persona'
            )
            ->join(
                'institutional.academic_cohorts as c',
                'c.id_cohorte',
                '=',
                'i.id_cohorte'
            )
            ->join(
                'institutional.academic_programs as pr',
                'pr.id_programa',
                '=',
                'c.id_programa'
            )
            ->join(
                'institutional.academic_groups as g',
                function ($join): void {
                    $join->on('g.id_grupo', '=', 'i.id_grupo')
                        ->on('g.id_cohorte', '=', 'i.id_cohorte');
                }
            )
            ->where('c.tipo', 'G');

        if (!empty($filters['id_cohorte'])) {
            $query->where(
                'i.id_cohorte',
                $filters['id_cohorte']
            );
        }

        if (!empty($filters['id_grupo'])) {
            $query->where(
                'i.id_grupo',
                $filters['id_grupo']
            );
        }

        if (!empty($filters['q'])) {
            $terms = preg_split(
                '/\s+/u',
                trim($filters['q']),
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            foreach ($terms as $term) {
                $pattern = '%'.addcslashes($term, '\\%_').'%';

                $query->where(function ($search) use ($pattern): void {
                    $search
                        ->where('i.matricula', 'ilike', $pattern)
                        ->orWhereRaw(
                            "concat_ws(' ',
                                pe.nombres,
                                pe.apellido_paterno,
                                pe.apellido_materno
                            ) ILIKE ?",
                            [$pattern]
                        );
                });
            }
        }

        if (!empty($filters['estado_acceso'])) {
            $status = $filters['estado_acceso'];

            $accountQuery = function ($subquery) use ($status): void {
                $subquery->selectRaw('1')
                    ->from('system.users as u')
                    ->whereColumn(
                        'u.id_persona',
                        'pe.id_persona'
                    );

                if ($status !== 'SIN_USUARIO') {
                    $subquery->where(
                        'u.access_status',
                        $status
                    );
                }
            };

            if ($status === 'SIN_USUARIO') {
                $query->whereNotExists($accountQuery);
            } else {
                $query->whereExists($accountQuery);
            }
        }

        $page = $query
            ->orderBy('pe.apellido_paterno')
            ->orderBy('pe.apellido_materno')
            ->orderBy('pe.nombres')
            ->orderBy('i.id_incorporacion')
            ->paginate(25, [
                'i.id_incorporacion',
                'pe.id_persona',
                'pe.nombres',
                'pe.apellido_paterno',
                'pe.apellido_materno',
                'pe.estatus as estado_persona',
                'i.matricula',
                'i.id_cohorte',
                'i.id_grupo',
                'pr.codigo as programa',
                'c.numero as generacion',
                'c.anio as anio',
                'g.codigo as grupo',
            ]);

        $accounts = collect();

        if ($canUsers && $page->count() > 0) {
            $userQuery = User::query()
                ->select([
                    'id',
                    'id_persona',
                    'email',
                    'access_status',
                ])
                ->whereIn(
                    'id_persona',
                    $page->getCollection()
                        ->pluck('id_persona')
                        ->unique()
                        ->values()
                        ->all()
                )
                ->with('roles:id,code,name');

            if ($canProfiles) {
                $userQuery->with([
                    'profiles' => fn ($profiles) => $profiles
                        ->select([
                            'system.profiles.id',
                            'system.profiles.code',
                            'system.profiles.name',
                        ]),
                ]);
            }

            $accounts = $userQuery
                ->orderBy('id')
                ->get()
                ->groupBy('id_persona');
        }

        $data = $page->getCollection()
            ->map(
                function ($row) use (
                    $accounts,
                    $canUsers,
                    $canProfiles
                ): array {
                    $result = (array) $row;

                    $result['usuarios'] = [];

                    if ($canUsers) {
                        $result['usuarios'] = $accounts
                            ->get($row->id_persona, collect())
                            ->map(
                                function (User $user) use (
                                    $canProfiles
                                ): array {
                                    return [
                                        'id' => (int) $user->id,
                                        'correo' => $user->email,
                                        'estado_acceso' => $user->access_status,
                                        'roles' => $user->roles
                                            ->map(fn ($role) => [
                                                'code' => $role->code,
                                                'name' => $role->name,
                                            ])->values()->all(),
                                        'perfiles' => $canProfiles
                                            ? $user->profiles
                                                ->map(fn ($profile) => [
                                                    'code' => $profile->code,
                                                    'name' => $profile->name,
                                                ])->values()->all()
                                            : [],
                                    ];
                                }
                            )->values()->all();
                    }

                    return $result;
                }
            )->values();

        $cohorts = DB::table('institutional.academic_cohorts as c')
            ->join(
                'institutional.academic_programs as p',
                'p.id_programa',
                '=',
                'c.id_programa'
            )
            ->where('c.tipo', 'G')
            ->orderBy('c.anio')
            ->orderBy('c.numero')
            ->get([
                'c.id_cohorte',
                'c.numero as generacion',
                'c.anio',
                'p.codigo as programa',
            ]);

        $groups = DB::table('institutional.academic_groups as g')
            ->join(
                'institutional.academic_cohorts as c',
                'c.id_cohorte',
                '=',
                'g.id_cohorte'
            )
            ->where('c.tipo', 'G')
            ->orderBy('g.codigo')
            ->get([
                'g.id_grupo',
                'g.id_cohorte',
                'g.codigo as grupo',
            ]);

        return response()->json([
            'data' => $data,
            'meta' => [
                'total' => $page->total(),
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
            ],
            'capacidades' => [
                'usuarios' => $canUsers,
                'perfiles' => $canProfiles,
            ],
            'catalogos' => [
                'cohortes' => $cohorts,
                'grupos' => $groups,
            ],
        ])->header('Cache-Control', 'no-store, private');
    }
}
