<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    protected $table = 'budgets';

    protected $fillable = [
        'user_id',
        'expense_type_id', // penting agar filter jenis pengeluaran bisa jalan
        'year',
        'month',
        'amount',
        'source',
    ];

    protected $casts = [
        'user_id'         => 'integer',
        'expense_type_id' => 'integer',
        'year'            => 'integer',
        'month'           => 'integer',
        'amount'          => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expenseType(): BelongsTo
    {
        return $this->belongsTo(ExpenseType::class);
    }
}
