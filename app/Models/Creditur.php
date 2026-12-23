<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Creditur extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'relation',
        'notes',
    ];

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class, 'creditor_party_id')->withTrashed();
    }
}
