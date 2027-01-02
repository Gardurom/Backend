<?php

namespace App\Modules\Academico\Presentation\Horarios;

use Illuminate\Http\JsonResponse;
use App\Modules\Academico\Application\Actions\Horarios\AuthorizeClassSchedule;
use App\Modules\Academico\Application\Exceptions\AcademicOperationFailure;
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
            $version = app(AuthorizeClassSchedule::class)->execute($data);
        } catch (AcademicOperationFailure $error) {
            if ($error->driverCode === 'P0001') {
                return response()->json([
                    'message' =>
                        'El horario no puede autorizarse en su estado actual. ' .
                        'Comprueba que sea la ultima version en borrador.',
                ], 409);
            }

            throw $error->getPrevious() ?? $error;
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