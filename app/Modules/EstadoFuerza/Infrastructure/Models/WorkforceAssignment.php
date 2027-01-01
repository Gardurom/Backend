<?php

declare(strict_types=1);

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WorkforceAssignment extends Model
{
    protected $table = 'institutional.workforce_assignments';

    protected $primaryKey = 'id_adscripcion';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'id_personal',
        'id_unidad',
        'id_adscripcion_anterior',
        'tipo_movimiento',
        'motivo',
        'creado_por_usuario_id'
    ];

    protected function casts(): array
    {
        return [
            'vigente_desde' => 'immutable_datetime',
            'created_at' => 'immutable_datetime'
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(
            WorkforceMember::class,
            'id_personal',
            'id_personal'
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

    public function previousAssignment(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'id_adscripcion_anterior',
            'id_adscripcion'
        );
    }
}