<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Cadastre extends Model
{
    protected $table = 'cadastres';

    protected $guarded = [];

    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class, 'entity_cadastres');
    }
}
