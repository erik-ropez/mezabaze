<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Email extends Model
{
    protected $table = 'emails';

    protected $guarded = [];

    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class, 'entity_emails')
            ->withPivot('type');
    }
}
