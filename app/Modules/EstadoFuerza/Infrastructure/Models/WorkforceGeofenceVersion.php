<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WorkforceGeofenceVersion extends Model
{
    protected $table =
        'institutional.workforce_geofence_versions';

    protected $primaryKey = 'id_version';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $hidden = [
        'geometria'
    ];

    protected $fillable = [
        'id_geocerca',
        'id_version_anterior',
        'id_unidad',
        'nombre',
        'descripcion',
        'tipo_movimiento',
        'motivo',
        'creado_por_usuario_id'
    ];

    protected function casts(): array
    {
        return [
            'numero_version' => 'integer',
            'activa' => 'boolean',
            'vigente_desde' => 'immutable_datetime',
            'created_at' => 'immutable_datetime'
        ];
    }

    public function geofence(): BelongsTo
    {
        return $this->belongsTo(
            WorkforceGeofence::class,
            'id_geocerca',
            'id_geocerca'
        );
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(
            WorkforceUnit::class,
            'id_unidad',
            'id_unidad'
        );
    }

    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'id_version_anterior',
            'id_version'
        );
    }
}
