<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receivable extends Model
{
    // Tambahkan SoftDeletes karena ada deleted_at di migration
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'opening_balance_id',
        'bank_id',
        'debtor_party_id',
        'transaction_date',
        'loan_amount',
        'payment_amount',
        'due_date',
        'status',
        'comment',
    ];

    protected $casts = [
        'transaction_date'    => 'date',
        'due_date'            => 'date',
        'loan_amount'         => 'decimal:2',
    ];

    /* =========================================================
       RELATIONSHIPS
       ========================================================= */

    /** Pihak yang berhutang (debitur) */
    // Ganti nama relasi dari 'debitur()' ke 'party()' agar konsisten dengan controller index()
    public function party(): BelongsTo
    {
        return $this->belongsTo(Debitur::class, 'debtor_party_id');
    }

    public function openingBalance(): BelongsTo
    {
        return $this->belongsTo(OpeningBalance::class, 'opening_balance_id');
    }


    /* =========================================================
       DERIVED / HELPER ATTRIBUTES
       ========================================================= */

    // Di dalam Receivable.php
    public function getOutstandingPrincipalAttribute(): float
    {
        return $this->remaining_amount;
    }


    public function cashReceipts(): HasMany
    {
        return $this->hasMany(CashReceipt::class);
    }

    public function getPaidAmountAttribute(): float
    {
        return round((float) $this->cashReceipts()->sum('amount'), 2);
    }

    // Sisa piutang = nilai piutang - yang sudah dibayar
    public function getRemainingAmountAttribute(): float
    {
        return (float) max(0, $this->loan_amount - $this->paid_amount);
    }


    // Status lunas / belum
    public function getIsSettledAttribute(): bool
    {
        return $this->remaining_amount <= 0.00001;
    }

    public function refreshSettlement(): void
    {
        $paid = $this->paid_amount;
        $this->payment_amount = $paid;
        $this->status = $paid <= 0 ? 'pending' : ($paid < (float) $this->loan_amount ? 'partial' : 'paid');
        $this->saveQuietly();
    }
}
