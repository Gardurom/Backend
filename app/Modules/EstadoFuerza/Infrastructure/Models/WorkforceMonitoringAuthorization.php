<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

final class WorkforceMonitoringAuthorization extends Model
{
    protected $table = 'institutional.workforce_monitoring_authorizations';

    protected $primaryKey = 'id_autorizacion';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'vigente_desde' => 'immutable_datetime',
            'vigente_hasta' => 'immutable_datetime',
            'aviso_confirmado' => 'boolean',
            'retencion_dias' => 'integer',
        ];
    }
}
