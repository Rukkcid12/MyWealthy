<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Person extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'relation', 'notes'];

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class)->withTrashed();
    }

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class)->withTrashed();
    }

    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class);
    }

    public function receivedGifts(): HasMany
    {
        return $this->gifts()->where('direction', 'received');
    }

    public function givenGifts(): HasMany
    {
        return $this->gifts()->where('direction', 'given');
    }
}
