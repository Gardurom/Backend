<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

final class WorkforceMonitoringAccessGrant extends Model
{
    protected $table =
        'institutional.workforce_monitoring_access_grants';

    protected $primaryKey = 'id_acceso';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'id_usuario' => 'integer',
            'otorgado_por_usuario_id' => 'integer',
            'vigente_desde' => 'immutable_datetime',
            'vigente_hasta' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
