<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PhoneNumber extends Model
{
    protected $table = 'phone_numbers';

    protected $guarded = [];

    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class, 'entity_phone_numbers')
            ->withPivot('type');
    }
}
