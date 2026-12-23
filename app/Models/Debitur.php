<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Debitur extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'relation',
        'notes',
    ];

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class, 'debtor_party_id')->withTrashed();
    }
}
