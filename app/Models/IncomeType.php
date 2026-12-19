<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class IncomeType extends Model
{
    use HasFactory;

    protected $table = 'income_types';

    // --- PERUBAHAN: Hapus 'user_id' dari fillable ---
    protected $fillable = [
        'name',
        'description',
    ];

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }
}
