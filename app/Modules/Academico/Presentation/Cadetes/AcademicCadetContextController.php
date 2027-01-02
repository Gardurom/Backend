<?php

declare(strict_types=1);

namespace App\Modules\Academico\Presentation\Cadetes;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Modules\Academico\Application\Actions\Cadetes\ReadCadetContext;

final class AcademicCadetContextController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->id_persona !== null,
            403
        );

        $personId = $user->id_persona;
        $render = static function ($rows): JsonResponse {
            return response()->json([
                'data' => [
                    'incorporaciones' => $rows,
                ],
            ]);
        };

        return app(ReadCadetContext::class)->read($personId, $render);
    }
}