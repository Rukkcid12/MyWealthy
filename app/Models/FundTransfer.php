<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FundTransfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'from_opening_balance_id',
        'to_opening_balance_id',
        'amount',
        'transaction_date',
        'description',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'transaction_date' => 'date',
    ];

    /* ========== RELATIONS ========== */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(OpeningBalance::class, 'from_opening_balance_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(OpeningBalance::class, 'to_opening_balance_id');
    }
}
