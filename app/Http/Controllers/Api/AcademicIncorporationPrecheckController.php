<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Academic\AcademicIncorporationPrecheckLookup;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AcademicIncorporationPrecheckController extends Controller
{
    public function show(
        Request $request,
        AcademicIncorporationPrecheckLookup $lookup
    ): JsonResponse {
        $data = $request->validate([
            'id_participante' => ['required', 'uuid'],
            'id_cohorte' => ['required', 'uuid'],
        ]);

        $record = $lookup->find(
            $data['id_participante'],
            $data['id_cohorte']
        );

        abort_if($record === null, 404);

        $active = $record->estatus_persona === 'ACTIVO';

        return response()->json([
            'data' => [
                'id_participante' => (string) $record->id_participante,
                'id_cohorte' => (string) $record->id_cohorte,
                'codigo_programa' => (string) $record->codigo_programa,
                'tipo_cohorte' => (string) $record->tipo_cohorte,
                'numero_cohorte' => (int) $record->numero_cohorte,
                'anio' => (int) $record->anio,
                'estatus_persona' => (string) $record->estatus_persona,
                'persona_activa' => $active,
                'estado_preliminar' => $active
                    ? 'REQUISITO_PERSONA_CUMPLIDO'
                    : 'BLOQUEADA_POR_ESTADO_PERSONA',
                'confirmacion_habilitada' => false,
                'matricula' => null,
                'verificaciones_pendientes' => [
                    'Adscripcion y estado de incorporacion',
                    'Tipo de participante C/I',
                    'Duplicidad e historial de matriculas',
                    'Orden inicial M09',
                    'Autorizacion especifica de confirmacion',
                    'Persistencia y auditoria institucional',
                ],
            ],
        ]);
    }
}
