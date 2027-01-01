<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class WorkforceUnit extends Model
{
    protected $table = 'institutional.workforce_units';

    protected $primaryKey = 'id_unidad';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'nombre',
        'id_unidad_padre',
        'creado_por_usuario_id'
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'created_at' => 'immutable_datetime'
        ];
    }

    public function parentUnit(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'id_unidad_padre',
            'id_unidad'
        );
    }

    public function childUnits(): HasMany
    {
        return $this->hasMany(
            self::class,
            'id_unidad_padre',
            'id_unidad'
        );
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(
            WorkforceAssignment::class,
            'id_unidad',
            'id_unidad'
        );
    }
}