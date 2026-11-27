<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;

final class AcademicClassScheduleAuthorizationController
{
    public function __invoke(string $id): JsonResponse
    {
        $data = Validator::make(
            ['id_horario' => $id],
            ['id_horario' => ['required', 'uuid']]
        )->validate();

        try {
            $version = DB::transaction(function () use ($data): int {
                $row = DB::selectOne(
                    'SELECT ' .
                    'institutional.authorize_academic_class_schedule(' .
                    'CAST(? AS uuid)) AS version',
                    [$data['id_horario']]
                );

                if ($row === null) {
                    throw new \RuntimeException(
                        'La autorizacion no devolvio una version.'
                    );
                }

                return (int) $row->version;
            });
        } catch (QueryException $error) {
            if ((string) $error->getCode() === 'P0001') {
                return response()->json([
                    'message' =>
                        'El horario no puede autorizarse en su estado actual. ' .
                        'Comprueba que sea la ultima version en borrador.',
                ], 409);
            }

            throw $error;
        }

        return response()->json([
            'data' => [
                'id_horario' => $data['id_horario'],
                'version' => $version,
                'estado' => 'VIGENTE',
            ],
            'message' => 'Horario autorizado institucionalmente.',
        ]);
    }
}