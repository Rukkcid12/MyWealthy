<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashBank extends Model
{
    use HasFactory;

    protected $table = 'cashbank';

    protected $fillable = [
        'bank_name',
        'bank_id',
        'user_id',
        'category',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class, 'bank_id');
    }

    public function openingbalance(): HasMany
    {
        return $this->hasMany(OpeningBalance::class, 'bank_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'bank_id');
    }

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class, 'bank_id');
    }

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class, 'bank_id');
    }

}
