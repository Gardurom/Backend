<?php

namespace App\Http\Controllers\Api;

use App\Actions\Credential\IssueInstitutionalCredential;
use App\Actions\Credential\ReplaceInstitutionalCredential;
use App\Actions\Credential\RevokeInstitutionalCredential;
use App\Models\InstitutionalCredential;
use App\Modules\Identidad\Application\PublicApi\AccountActor;
use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

final class InstitutionalCredentialManagementController
{
    public function issue(
        Request $request,
        IssueInstitutionalCredential $action
    ): JsonResponse {
        $actor = $request->user();

        if (!app(AccountModelType::class)->acceptsActor($actor)) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $data = $request->validate([
            'id_persona' => ['required', 'uuid'],
            'categoria' => [
                'required',
                'string',
                'regex:/^[A-Z][A-Z0-9_]{1,39}$/D',
            ],
        ]);

        try {
            $credential = $action->execute(
                $actor,
                $data['id_persona'],
                $data['categoria']
            );

            return response()->json([
                'message' => 'Credencial emitida.',
                'credencial' => $this->credentialData($credential),
            ], 201);
        } catch (AuthorizationException $e) {
            return $this->forbidden();
        } catch (InvalidArgumentException $e) {
            return $this->invalid();
        } catch (RuntimeException $e) {
            return $this->operationFailure($e);
        }
    }

    public function replace(
        Request $request,
        string $credencial,
        ReplaceInstitutionalCredential $action
    ): JsonResponse {
        $actor = $request->user();

        if (!app(AccountModelType::class)->acceptsActor($actor)) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $data = $request->validate([
            'motivo' => ['required', 'string', 'max:1000'],
        ]);

        if (
            trim($data['motivo']) === '' ||
            strlen(trim($data['motivo'])) > 1000
        ) {
            return $this->invalid();
        }

        try {
            $replacement = $action->execute(
                $actor,
                $credencial,
                $data['motivo']
            );

            return response()->json([
                'message' => 'Credencial repuesta.',
                'credencial' => $this->credentialData($replacement),
            ], 201);
        } catch (AuthorizationException $e) {
            return $this->forbidden();
        } catch (InvalidArgumentException $e) {
            return $this->invalid();
        } catch (RuntimeException $e) {
            return $this->operationFailure($e);
        }
    }

    public function revoke(
        Request $request,
        string $credencial,
        RevokeInstitutionalCredential $action
    ): JsonResponse {
        $actor = $request->user();

        if (!app(AccountModelType::class)->acceptsActor($actor)) {
            return response()->json(['message' => 'No autenticado.'], 401);
        }

        $data = $request->validate([
            'motivo' => ['required', 'string', 'max:1000'],
        ]);

        if (
            trim($data['motivo']) === '' ||
            strlen(trim($data['motivo'])) > 1000
        ) {
            return $this->invalid();
        }

        try {
            $action->execute(
                $actor,
                $credencial,
                $data['motivo']
            );

            return response()->json([
                'message' => 'Credencial revocada.',
            ]);
        } catch (AuthorizationException $e) {
            return $this->forbidden();
        } catch (InvalidArgumentException $e) {
            return $this->invalid();
        } catch (RuntimeException $e) {
            return $this->operationFailure($e);
        }
    }

    public function currentForPerson(
        Request $request,
        string $id_persona
    ): JsonResponse {
        $actor = $request->user();

        if (!app(AccountModelType::class)->acceptsActor($actor)) {
            return response()->json([
                'message' => 'No autenticado.',
            ], 401);
        }

        $credential = InstitutionalCredential::query()
            ->where('id_persona', $id_persona)
            ->where('estado', 'VIGENTE')
            ->first();

        return response()->json([
            'credencial' => $credential === null
                ? null
                : $this->credentialData($credential),
        ]);
    }
    private function credentialData(
        InstitutionalCredential $credential
    ): array {
        return [
            'id_credencial' => $credential->getAttribute('id_credencial'),
            'id_persona' => $credential->getAttribute('id_persona'),
            'folio' => $credential->getAttribute('folio'),
            'uid_qr' => $credential->getAttribute('uid_qr'),
            'categoria' => $credential->getAttribute('categoria'),
            'estado' => $credential->getAttribute('estado'),
            'vigente_desde' => $credential->getAttribute('vigente_desde'),
            'vigente_hasta' => $credential->getAttribute('vigente_hasta'),
        ];
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'message' => 'Operacion no autorizada.',
        ], 403);
    }

    private function invalid(): JsonResponse
    {
        return response()->json([
            'message' => 'Datos de credencial invalidos.',
        ], 422);
    }

    private function operationFailure(RuntimeException $e): JsonResponse
    {
        $message = $e->getMessage();

        if (
            str_contains($message, 'no tiene permiso') ||
            str_contains($message, 'Se requieren permisos') ||
            str_contains($message, 'no esta habilitado')
        ) {
            return $this->forbidden();
        }

        return response()->json([
            'message' => 'No fue posible completar la operacion.',
        ], 409);
    }
}