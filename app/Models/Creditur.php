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

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class, 'phone');
    }
}
