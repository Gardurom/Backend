<?php

declare(strict_types=1);

return [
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
