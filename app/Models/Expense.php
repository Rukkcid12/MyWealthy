<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'opening_balance_id',
        'expense_type_id',
        'transaction_date',
        'amount',
        'description',
        'bank_id',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount'           => 'decimal:2',
    ];

    /** Global scope and owner assignment. Ledger updates run in ExpenseObserver. */
    protected static function booted(): void
    {
        // Filter data per user login
        static::addGlobalScope('name', function (Builder $builder) {
            if (Auth::check()) {
                $builder->where($builder->qualifyColumn('user_id'), Auth::id());
            }
        });
        // Set user_id otomatis saat create
        static::creating(function (self $m) {
            if (Auth::check()) $m->user_id = Auth::id();
        });

    }

    /* =========================
       Relationships
       ========================= */
    public function openingBalance()
    {
        return $this->belongsTo(\App\Models\OpeningBalance::class);
    }

    public function expenseType()
    {
        return $this->belongsTo(ExpenseType::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function gifts(): HasMany
    {
        return $this->hasMany(Gift::class);
    }
}
