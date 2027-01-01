<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class WorkforceRouteCheckpointPlan extends Model
{
    protected $table =
        'institutional.workforce_route_checkpoint_plans';

    protected $primaryKey = 'id_plan';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_version_ruta',
        'id_plan_anterior',
        'motivo',
        'puntos',
        'creado_por_usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'numero_revision' => 'integer',
            'puntos' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function routeVersion(): BelongsTo
    {
        return $this->belongsTo(
            WorkforceRouteVersion::class,
            'id_version_ruta',
            'id_version'
        );
    }

    public function previousPlan(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'id_plan_anterior',
            'id_plan'
        );
    }

    public function nextPlans(): HasMany
    {
        return $this->hasMany(
            self::class,
            'id_plan_anterior',
            'id_plan'
        );
    }
}
