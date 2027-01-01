<?php

namespace App\Modules\EstadoFuerza\Infrastructure\Models;

use App\Modules\Identidad\Application\PublicApi\AccountModelType;
use App\Modules\Identidad\Application\PublicApi\PersonModelType;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkforceMember extends Model
{
    protected $table = 'institutional.workforce_members';

    protected $primaryKey = 'id_personal';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'fecha_incorporacion' => 'date',
            'fecha_baja' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(
            app(PersonModelType::class)->model,
            'id_persona',
            'id_persona'
        );
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(
            app(AccountModelType::class)->model,
            'creado_por_usuario_id',
            'id'
        );
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(
            app(AccountModelType::class)->model,
            'actualizado_por_usuario_id',
            'id'
        );
    }
}
