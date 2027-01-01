<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

final class WorkforceMonitoringObservation extends Model
{
    protected $table =
        'institutional.workforce_monitoring_observations';

    protected $primaryKey = 'id_observacion';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $hidden = [
        'geometria',
    ];

    protected function casts(): array
    {
        return [
            'observado_en' => 'immutable_datetime',
            'recibido_en' => 'immutable_datetime',
            'eliminar_desde' => 'immutable_datetime',
        ];
    }
}
