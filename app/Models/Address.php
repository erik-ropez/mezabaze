<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Address extends Model
{
    protected $table = 'addresses';

    protected $guarded = [];

    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class, 'entity_addresses')
            ->withPivot('type');
    }
}
