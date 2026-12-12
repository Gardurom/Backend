<?php

declare(strict_types=1);

return [
    'voz' => [
        'python' => env('SIGA_VOSK_PYTHON', 'C:/Python314/python.exe'),
        'directorio' => env('SIGA_VOSK_ROOT', dirname(base_path()).'/vosk'),
    ],
    'ia_local' => [
        // La activacion requiere comprobar el servidor local,
        // el modelo instalado y la desactivacion de la nube.
        'habilitado' => env('SIGA_ASISTENTE_OLLAMA_HABILITADO', false),
        'solo_local_confirmado' => env(
            'SIGA_ASISTENTE_OLLAMA_SOLO_LOCAL_CONFIRMADO',
            false
        ),
        'modelo' => env('SIGA_ASISTENTE_OLLAMA_MODELO', ''),
    ],
];
