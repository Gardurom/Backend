<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

final class WorkforceMonitoringAccessRevocation extends Model
{
    protected $table =
        'institutional.workforce_monitoring_access_revocations';

    protected $primaryKey = 'id_acceso';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'revocado_por_usuario_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
