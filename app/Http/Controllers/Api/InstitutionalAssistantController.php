<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\InstitutionalAssistantInterpreter;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InstitutionalAssistantController extends Controller
{
    public function __invoke(
        Request $request,
        InstitutionalAssistantInterpreter $interpreter,
        AcademicCadetTeacherEvaluationsController $evaluations
    ): JsonResponse {
        $input = $request->validate([
            'mensaje' => ['required', 'string', 'max:300'],
        ]);

        $intent = $interpreter->interpret($input['mensaje']);

        // Las consultas conocidas no necesitan IA.
        // El modelo solo puede seleccionar intenciones autorizadas.
        // No recibe resultados institucionales ni identificadores.
        if (
            $intent === null &&
            $request->user()?->id_persona !== null
        ) {
            $intent = app(
                \App\Actions\InstitutionalAssistantLocalClassifier::class
            )->classify($input['mensaje']);
        }

        if ($intent === null) {
            return response()->json([
                'estado' => 'NO_RECONOCIDA',
                'intencion' => null,
                'respuesta' => 'Por ahora puedo consultar tus propias '
                    . 'evaluaciones y las que tienes pendientes.',
                'data' => null,
            ]);
        }

        // Reutilizar exclusivamente el contrato academico existente.
        // La ruta mantiene los mismos permisos institucionales.
        // No utilizar identificadores enviados por el solicitante.
        $response = $evaluations($request);

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $payload = $response->getData(true);

        abort_unless(
            is_array($payload['data']['evaluaciones'] ?? null),
            503,
            'Consulta institucional no disponible.'
        );

        return response()->json(
            $interpreter->format($intent, $payload['data'])
        );
    }
}
