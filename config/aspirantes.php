<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Habilitacion institucional de Aspirantes
    |--------------------------------------------------------------------------
    |
    | Cada instalacion autoriza expresamente el modulo y el servidor
    | PostgreSQL al que puede conectarse.
    |
    */

    'habilitado' => env('SIGA_ASPIRANTES_HABILITADO', false),

    'direccion_bd' => env('SIGA_ASPIRANTES_DIRECCION_BD'),

    'puerto_bd' => env('SIGA_ASPIRANTES_PUERTO_BD'),

    /*
    |--------------------------------------------------------------------------
    | Procesos de admision autorizados
    |--------------------------------------------------------------------------
    |
    | Lista explicita de claves institucionales separadas por comas.
    | No se incluyen procesos ficticios ni claves de produccion por defecto.
    | La ausencia de configuracion no autoriza ningun proceso.
    |
    */

    'claves_procesos' => env(
        'SIGA_ASPIRANTES_PROCESOS_AUTORIZADOS'
    ),

];
