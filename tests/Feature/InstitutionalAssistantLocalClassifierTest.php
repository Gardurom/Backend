<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\InstitutionalAssistantInterpreter;
use App\Actions\InstitutionalAssistantLocalClassifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class InstitutionalAssistantLocalClassifierTest extends TestCase
{
    private const URL = 'http://127.0.0.1:11434/api/generate';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'asistente.ia_local.habilitado' => true,
            'asistente.ia_local.solo_local_confirmado' => true,
            'asistente.ia_local.modelo' => 'modelo-prueba:local',
        ]);

        Http::preventStrayRequests();
    }

    public function test_disabled_engine_never_sends_requests(): void
    {
        config(['asistente.ia_local.habilitado' => false]);

        Http::fake();

        $engine = new InstitutionalAssistantLocalClassifier();

        $this->assertNull(
            $engine->classify('Que me queda por evaluar?')
        );

        Http::assertNothingSent();
    }

    public function test_requires_confirmed_local_configuration(): void
    {
        config([
            'asistente.ia_local.solo_local_confirmado' => false,
        ]);

        Http::fake();

        $this->assertNull(
            (new InstitutionalAssistantLocalClassifier())
                ->classify('Mis evaluaciones')
        );

        Http::assertNothingSent();
    }

    public function test_returns_only_a_catalogued_intention(): void
    {
        Http::fake([
            self::URL => Http::response([
                'done' => true,
                'response' => json_encode([
                    'intencion' =>
                        InstitutionalAssistantInterpreter::PENDING,
                ]),
            ]),
        ]);

        $result = (new InstitutionalAssistantLocalClassifier())
            ->classify('Que obligaciones de evaluacion me quedan?');

        $this->assertSame(
            InstitutionalAssistantInterpreter::PENDING,
            $result
        );

        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return $request->url() === self::URL
                && $request->method() === 'POST'
                && $data['model'] === 'modelo-prueba:local'
                && $data['stream'] === false
                && $data['prompt'] ===
                    'Que obligaciones de evaluacion me quedan?'
                && !array_key_exists('user_id', $data)
                && !array_key_exists('evaluaciones', $data)
                && !array_key_exists('credentials', $data);
        });

        Http::assertSentCount(1);
    }

    public function test_rejects_arbitrary_model_outputs(): void
    {
        foreach ([
            '{"intencion":"EJECUTAR_SQL"}',
            '{"intencion":"MIS_EVALUACIONES","sql":"SELECT 1"}',
            '{"intencion":"NO_RECONOCIDA"}',
            '{"intencion":["MIS_EVALUACIONES"]}',
            'SELECT * FROM system.users',
            'Respuesta sin estructura',
        ] as $output) {

            Http::fake([
                self::URL => Http::response([
                    'done' => true,
                    'response' => $output,
                ]),
            ]);

            $this->assertNull(
                (new InstitutionalAssistantLocalClassifier())
                    ->classify('Consulta de prueba')
            );
        }
    }

    public function test_refuses_cloud_or_remote_model_names(): void
    {
        Http::fake();

        foreach ([
            'modelo-cloud',
            'modelo:cloud',
            'https://example.invalid/modelo',
            'usuario/modelo',
            '',
        ] as $model) {
            config(['asistente.ia_local.modelo' => $model]);

            $this->assertNull(
                (new InstitutionalAssistantLocalClassifier())
                    ->classify('Mis evaluaciones')
            );
        }

        Http::assertNothingSent();
    }

    public function test_unavailable_engine_fails_without_data(): void
    {
        Http::fake([
            self::URL => Http::response([], 503),
        ]);

        $this->assertNull(
            (new InstitutionalAssistantLocalClassifier())
                ->classify('Consulta de prueba')
        );
    }

    public function test_connection_failure_preserves_safe_fallback(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Conexion de prueba');
        });

        $this->assertNull(
            (new InstitutionalAssistantLocalClassifier())
                ->classify('Consulta de prueba')
        );
    }

    public function test_incomplete_model_response_is_rejected(): void
    {
        Http::fake([
            self::URL => Http::response([
                'done' => false,
                'response' => '{"intencion":"MIS_EVALUACIONES"}',
            ]),
        ]);

        $this->assertNull(
            (new InstitutionalAssistantLocalClassifier())
                ->classify('Consulta de prueba')
        );
    }
}
