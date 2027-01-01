<?php

declare(strict_types=1);

namespace App\Modules\Asistente\Application\Actions;

use Illuminate\Support\Str;
use InvalidArgumentException;

final class InstitutionalAssistantInterpreter
{
    public const ALL = 'MIS_EVALUACIONES';

    public const PENDING = 'MIS_EVALUACIONES_PENDIENTES';

    public function interpret(string $message): ?string
    {
        $normalized = strtolower(Str::ascii($message));

        $normalized = trim(
            preg_replace('/[^a-z0-9]+/', ' ', $normalized) ?? ''
        );

        return match ($normalized) {
            'mis evaluaciones',
            'cuales son mis evaluaciones',
            'que evaluaciones tengo',
            'consultar mis evaluaciones',
            'muestrame mis evaluaciones',
            'ver mis evaluaciones' => self::ALL,

            'mis evaluaciones pendientes',
            'evaluaciones pendientes',
            'que evaluaciones tengo pendientes',
            'cuales son mis evaluaciones pendientes',
            'que materias me faltan por evaluar',
            'que profesores debo evaluar',
            'que docentes debo evaluar',
            'a que profesores debo evaluar',
            'que evaluaciones me faltan' => self::PENDING,

            default => null,
        };
    }

    public function format(string $intent, array $data): array
    {
        if (!in_array($intent, [self::ALL, self::PENDING], true)) {
            throw new InvalidArgumentException('Intencion no admitida.');
        }

        $items = $data['evaluaciones'] ?? null;

        if (!is_array($items)) {
            throw new InvalidArgumentException('Contrato de datos invalido.');
        }

        $selected = [];
        $summary = [
            'total' => 0,
            'pendientes' => 0,
            'disponibles' => 0,
            'evaluadas' => 0,
            'vencidas' => 0,
        ];

        foreach ($items as $item) {
            $state = $item['estado'] ?? null;

            $summaryKey = match ($state) {
                'PENDIENTE' => 'pendientes',
                'DISPONIBLE' => 'disponibles',
                'EVALUADA' => 'evaluadas',
                'VENCIDA' => 'vencidas',
                default => throw new InvalidArgumentException(
                    'Estado de evaluacion desconocido.'
                ),
            };

            $summary['total']++;
            $summary[$summaryKey]++;

            if (
                $intent === self::PENDING &&
                !in_array($state, ['PENDIENTE', 'DISPONIBLE'], true)
            ) {
                continue;
            }

            $selected[] = [
                'id_asignacion' => $item['id_asignacion'] ?? null,
                'materia' => $item['materia'] ?? null,
                'docente' => $item['docente'] ?? null,
                'estado' => $state,
                'apertura_evaluacion' => $item['apertura_evaluacion'] ?? null,
                'cierre_evaluacion' => $item['cierre_evaluacion'] ?? null,
            ];
        }

        $count = count($selected);

        if ($intent === self::PENDING) {
            $message = $count === 0
                ? 'No tienes evaluaciones pendientes ni disponibles.'
                : sprintf(
                    'Tienes %d evaluaciones pendientes y %d disponibles.',
                    $summary['pendientes'],
                    $summary['disponibles']
                );
        } else {
            $message = sprintf(
                'Tienes %d evaluaciones: %d pendientes, %d disponibles, '
                . '%d evaluadas y %d vencidas.',
                $summary['total'],
                $summary['pendientes'],
                $summary['disponibles'],
                $summary['evaluadas'],
                $summary['vencidas']
            );
        }

        return [
            'estado' => 'RESUELTA',
            'intencion' => $intent,
            'respuesta' => $message,
            'data' => [
                'resumen' => $summary,
                'resultados' => $count,
                'evaluaciones' => $selected,
            ],
        ];
    }
}
