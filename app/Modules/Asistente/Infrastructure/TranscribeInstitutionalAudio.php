<?php

declare(strict_types=1);

namespace App\Modules\Asistente\Infrastructure;

use Symfony\Component\Process\Process;

final class TranscribeInstitutionalAudio
{
    public function transcribe(string $audio): array
    {
        abort_unless(
            strlen($audio) >= 8000 &&
            strlen($audio) <= 384000 &&
            strlen($audio) % 2 === 0,
            422, 'Audio PCM invalido.'
        );

        $python = config('asistente.voz.python');
        $root = config('asistente.voz.directorio');

        abort_unless(is_string($python) && is_file($python)
            && is_string($root) && is_dir($root), 503,
            'Reconocimiento local no disponible.');

        try {
            $process = new Process([
                $python, '-I', '-B',
                resource_path('asistente/vosk_transcribir.py'),
                $root,
            ], base_path());

            $process->setInput($audio);
            $process->setTimeout(25);
            $process->mustRun();

            $data = json_decode(
                $process->getOutput(), true, 4, JSON_THROW_ON_ERROR
            );

            if (!is_string($data['texto'] ?? null)) {
                throw new \RuntimeException('Respuesta invalida.');
            }

            return ['texto' => $data['texto']];
        } catch (\Throwable $error) {
            abort(503, 'Reconocimiento de voz no disponible.');
        }
    }
}