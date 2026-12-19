<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\CurrentAmount;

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
        // Jika Anda mencatat total pembayaran di kolom 'payment_amount' pada tabel receivables
        $paid = (float) $this->payment_amount;

        // Jika Anda tidak menggunakan payment_amount di model dan hanya mengandalkan Pemasukan:
        // $paid = 0.0; 

        return round((float) $this->loan_amount - $paid, 2);
    }

    /* =========================================================
       MODEL EVENTS (Recalculate saldo)
       ========================================================= */
    protected static function booted()
    {
        $recalc = function (self $model): void {
            if ($model->opening_balance_id) {
                CurrentAmount::sync((int) $model->opening_balance_id);
            }
        };

        static::created($recalc);
        static::deleted($recalc);

        static::updated(function (self $model) use ($recalc) {
            if ($model->wasChanged('opening_balance_id')) {
                $originalId = $model->getOriginal('opening_balance_id');
                if ($originalId) {
                    CurrentAmount::sync((int) $originalId);
                }
            }

            $recalc($model);
        });
    }

    public function cashReceipts(): HasMany
    {
        return $this->hasMany(CashReceipt::class);
    }

    public function getPaidAmountAttribute(): float
    {
        // 1) Total pembayaran yang tercatat di kolom payment_amount
        $manualPaid = (float) $this->payment_amount;

        // 2) Total pembayaran yang tercatat di tabel cash_receipts
        $fromReceipts = (float) $this->cashReceipts()->sum('amount');

        // Total semua pembayaran
        return round($manualPaid + $fromReceipts, 2);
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
}
