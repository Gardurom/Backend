<?php

namespace App\Modules\Acceso\Infrastructure\Models;

use App\Modules\Identidad\Application\PublicApi\AccountModelType;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Profile extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'system.profiles';

    public function profileGroup(): BelongsTo
    {
        return $this->belongsTo(
            ProfileGroup::class,
            'profile_group_id',
            'id'
        );
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            app(AccountModelType::class)->model,
            'system.user_profiles',
            'profile_id',
            'user_id'
        )
            ->withPivot('is_default')
            ->withTimestamps();
    }
}
