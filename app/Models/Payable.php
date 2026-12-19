<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\CurrentAmount;

class Payable extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'opening_balance_id',
        'bank_id',
        'creditor_party_id',
        'transaction_date',
        'loan_amount',
        'payment_amount',        // boleh untuk cache, tapi perhitungan utama pakai payments
        'due_date',
        'status',
        'comment',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'due_date'         => 'date',
        'loan_amount'      => 'decimal:2',
    ];

    /* =========================================================
       RELATIONSHIPS
       ========================================================= */

    public function party(): BelongsTo
    {
        return $this->belongsTo(Creditur::class, 'creditor_party_id');
    }

    public function openingBalance(): BelongsTo
    {
        return $this->belongsTo(OpeningBalance::class, 'opening_balance_id');
    }

    /** Semua pembayaran hutang */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'payable_id');
    }


    /* =========================================================
       HELPER ATTRIBUTES
       ========================================================= */

    /** Total pembayaran dari tabel payments */
    public function getTotalPaidAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    /** Sisa hutang */
    public function getOutstandingPrincipalAttribute(): float
    {
        return round($this->loan_amount - $this->total_paid, 2);
    }

    /** Update status */
    public function refreshStatus(): void
    {
        if ($this->total_paid <= 0) {
            $this->status = 'pending';
        } elseif ($this->total_paid < $this->loan_amount) {
            $this->status = 'partial';
        } else {
            $this->status = 'paid';
        }

        $this->saveQuietly();
    }


    /* =========================================================
       MODEL EVENTS (Trigger Recalc)
       ========================================================= */

    protected static function booted()
    {
        $sync = function (self $model): void {
            if ($model->opening_balance_id) {
                CurrentAmount::sync((int) $model->opening_balance_id);
            }
        };

        static::created($sync);
        static::deleted($sync);

        static::updated(function (self $model) use ($sync) {
            if ($model->wasChanged('opening_balance_id')) {
                $original = $model->getOriginal('opening_balance_id');
                if ($original) {
                    CurrentAmount::sync($original);
                }
            }

            $sync($model);
        });
    }
}
