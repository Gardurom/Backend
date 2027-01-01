<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

final class WorkforceMonitoringRevocation extends Model
{
    protected $table = 'institutional.workforce_monitoring_revocations';

    protected $primaryKey = 'id_autorizacion';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }
}
