<?php

namespace App\Http\Controllers\Api;

use App\Modules\AltaCuenta\Application\PublicApi\AvailableAccountPersons;
use App\Actions\User\CreateUser;
use App\Http\Controllers\Controller;
use App\Modules\Acceso\Application\Ports\UserDirectoryQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function store(
        Request $request,
        CreateUser $createUser
    ): JsonResponse {
        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => mb_strtolower(
                    trim($request->input('email'))
                ),
            ]);
        }

        $validated = $request->validate([
            'id_persona' => [
                'required',
                'uuid',
                Rule::exists('pgsql.institutional.persons', 'id_persona'),
                Rule::unique('pgsql.system.users', 'id_persona'),
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('pgsql.system.users', 'email'),
            ],
            'password' => [
                'required',
                'string',
                'min:15',
                'confirmed',
            ],
        ]);

        $user = $createUser->execute(
            $validated['id_persona'],
            $validated['email'],
            $validated['password'],
            (int) $request->user()->getAuthIdentifier()
        );

        return response()->json([
            'id' => $user->id,
            'id_persona' => $user->id_persona,
            'name' => $user->name,
            'email' => $user->email,
            'access_status' => $user->access_status,
        ], 201);
    }

    public function availablePersons(
        Request $request,
        AvailableAccountPersons $available
    ): JsonResponse {
        $validated = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'persona' => ['nullable', 'string', 'max:100'],
            'expediente' => ['nullable', 'string', 'max:13'],
            'fecha_registro' => ['nullable', 'date_format:Y-m-d'],
            'forma_registro' => ['nullable', Rule::in(['INDIVIDUAL', 'MASIVO', 'NO_DETERMINADO'])],
        ]);

        return response()->json($available->search($validated));
    }

    public function index(
        Request $request,
        UserDirectoryQuery $directory
    ): JsonResponse
    {
        $validated = $request->validate([
            'role_id' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                Rule::exists('pgsql.system.roles', 'id'),
            ],
            'access_status' => [
                'sometimes',
                'required',
                Rule::in(['PENDIENTE', 'HABILITADO', 'DESHABILITADO']),
            ],
            'restriction' => [
                'sometimes',
                'required',
                Rule::in([
                    'blocked',
                    'suspended',
                    'validity_future',
                    'validity_expired',
                ]),
            ],
        ]);

        return response()->json($directory->search($validated));
    }
}
