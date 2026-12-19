<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GiftPerson extends Model
{
    protected $table = 'gift_people';

    protected $fillable = [
        'user_id',
        'name',
        'relationship',
    ];

    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class, 'gift_person_id');
    }

    public function receivedGifts(): HasMany
    {
        return $this->hasMany(Gift::class, 'gift_person_id')->where('direction', 'received');
    }

    public function givenGifts(): HasMany
    {
        return $this->hasMany(Gift::class, 'gift_person_id')->where('direction', 'given');
    }
}
