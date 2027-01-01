<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class WorkforceRoute extends Model
{
    protected $table =
        'institutional.workforce_routes';

    protected $primaryKey = 'id_ruta';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'creado_por_usuario_id'
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime'
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(
            WorkforceRouteVersion::class,
            'id_ruta',
            'id_ruta'
        );
    }
}
