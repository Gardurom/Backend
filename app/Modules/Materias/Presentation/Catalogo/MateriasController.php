<?php

declare(strict_types=1);

namespace App\Modules\Materias\Presentation\Catalogo;

use App\Modules\Materias\Application\Actions\Catalogo\ListarMaterias;
use App\Modules\Materias\Application\Actions\Catalogo\CorregirCodigoMateria;
use App\Modules\Materias\Application\Exceptions\Catalogo\CorreccionMateriaException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class MateriasController
{
    public function index(
        Request $request,
        ListarMaterias $action
    ): JsonResponse {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'id_horario' => ['nullable', 'uuid'],
            'id_grupo' => ['nullable', 'uuid'],
            'estado' => ['nullable', 'string', 'max:30'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        return response()->json(
            $action->execute(
                trim($data['q'] ?? ''),
                $data['id_horario'] ?? null,
                $data['id_grupo'] ?? null,
                $data['estado'] ?? null,
                (int) ($data['page'] ?? 1),
                (int) ($data['per_page'] ?? 25)
            )
        )->header('Cache-Control', 'no-store, private');
    }

    public function updateCode(
        Request $request,
        string $id,
        string $subject,
        CorregirCodigoMateria $action
    ): JsonResponse {
        $data = $request->validate([
            'codigo' => [
                'required',
                'string',
                'regex:/^[A-Z0-9._-]{1,40}$/D',
            ],
        ]);

        try {
            $result = $action->execute(
                $id,
                $subject,
                $data['codigo'],
                $request->user()->getKey()
            );
        } catch (CorreccionMateriaException $error) {
            if ($error->motivo === CorreccionMateriaException::NO_AUTORIZADA) {
                abort(403, 'Operacion no autorizada.');
            }

            if ($error->motivo === CorreccionMateriaException::NO_LOCALIZADA) {
                abort(404, 'Materia del horario no localizada.');
            }

            if ($error->motivo === CorreccionMateriaException::CONDICIONES_INCUMPLIDAS) {
                throw ValidationException::withMessages([
                    'codigo' =>
                        'La correccion no cumple las condiciones institucionales.',
                ]);
            }

            throw $error;
        }

        return response()->json([
            'data' => [
                'id_horario' => $id,
                'id_materia_horario' => $result,
                'codigo_materia' => $data['codigo'],
            ],
        ])->header('Cache-Control', 'no-store, private');
    }
}
