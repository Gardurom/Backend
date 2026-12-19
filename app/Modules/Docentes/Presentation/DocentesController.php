<?php

declare(strict_types=1);

namespace App\Modules\Docentes\Presentation;

use App\Modules\Docentes\Application\Actions\ListarDocentes;
use App\Modules\Docentes\Application\Actions\ConsultarDocente;
use App\Modules\Docentes\Application\Actions\RegistrarDocente;
use App\Modules\Acceso\Application\PublicApi\UserQueryContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DocentesController
{
    public function index(
        Request $request,
        ListarDocentes $action
    ): JsonResponse {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        return response()->json(
            $action->execute(
                (string) ($data['q'] ?? ''),
                (int) ($data['page'] ?? 1),
                (int) ($data['per_page'] ?? 20)
            )
        );
    }

    public function show(
        Request $request,
        string $id,
        ConsultarDocente $action
    ): JsonResponse {
        $management = $request->boolean('gestion');

        $result = $action->execute(
            $id,
            $management
        );

        abort_if($result === null, 404);

        $response = response()->json($result);

        if ($management) {
            $response->header(
                'Cache-Control',
                'no-store, private'
            );
        }

        return $response;
    }

    public function store(
        Request $request,
        RegistrarDocente $action,
        UserQueryContract $users
    ): JsonResponse {
        $actor = $users->currentUserId();

        abort_if($actor === null, 401);
        $data = $request->validate([
            'id_persona' => ['required', 'uuid'],
        ]);

        return response()->json([
            'data' => $action->execute(
                $actor,
                $data['id_persona']
            ),
        ], 201);
    }
}
