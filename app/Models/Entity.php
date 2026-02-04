<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Entity extends Model
{
    protected $table = 'entities';

    protected $guarded = [];

    public function phoneNumbers(): BelongsToMany
    {
        return $this->belongsToMany(PhoneNumber::class, 'entity_phone_numbers')
            ->withPivot('type');
    }

    public function emails(): BelongsToMany
    {
        return $this->belongsToMany(Email::class, 'entity_emails')
            ->withPivot('type');
    }

    public function addresses(): BelongsToMany
    {
        return $this->belongsToMany(Address::class, 'entity_addresses')
            ->withPivot('type');
    }

    public function cadastres(): BelongsToMany
    {
        return $this->belongsToMany(Cadastre::class, 'entity_cadastres');
    }
}
