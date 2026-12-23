<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\CurrentAmount;

/**
 * Model: OpeningBalance (Saldo Awal)
 *
 * Saldo berjalan dihitung oleh CurrentAmount dari jurnal bank.
 */
class OpeningBalance extends Model
{
    /* ============================================================
     | 1) Mass assignment & casting kolom
     |============================================================*/
    protected $fillable = [
        'id',
        'name',
        'category',
        'opening_amount',
        'current_amount',
        'effective_date',
        'notes',
        'user_id',
        'bank_id',
    ];

    protected $casts = [
        'id'                => 'integer',
        'name'              => 'string',
        'category'          => 'string',
        'opening_amount'    => 'decimal:2',
        'current_amount'    => 'decimal:2',
        'effective_date'    => 'date',
        'notes'             => 'string',
        'user_id'           => 'string',
        'bank_id'           => 'string',
    ];

    /* ============================================================
     | 2) Model events (creating)
     |============================================================*/
    protected static function booted(): void
    {
        static::creating(function (self $model) {
            // Default current_amount mengikuti opening_amount bila masih null
            if (is_null($model->current_amount)) {
                $model->current_amount = $model->opening_amount;
            }
        });
    }

    /* ============================================================
     | 3) RELATIONS
     |============================================================*/
    /** Pemilik saldo (user) */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(CashBank::class, 'bank_id');
    }

    /** Riwayat penyesuaian saldo awal */
    public function adjustments(): HasMany
    {
        return $this->hasMany(\App\Models\BalanceAdjustment::class, 'opening_balance_id');
    }

    /** Daftar Bank*/
    public function cashbank(): HasMany
    {
        return $this->hasMany(CashBank::class);
    }

    /** Daftar pengeluaran yang terhubung */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** Daftar pemasukan yang terhubung */
    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }

    /* ============================================================
     | 4) ACCESSORS
     |============================================================*/
    /** Pastikan accessor mengembalikan float */
    public function getCurrentAmountAttribute(): float
    {
        return (float) ($this->attributes['current_amount'] ?? 0.0);
    }

    /** Read the current balance from the shared ledger calculation. */
    public function computeCurrentAmount(): float
    {
        return CurrentAmount::compute((int) $this->id);
    }

    /** Explicit compatibility helper for callers that request a rebuild. */
    public function recalcAndPersist(): void
    {
        CurrentAmount::sync((int) $this->id);
        $this->refresh();
    }

    /** Static helper retained for older callers. */
    public static function recalculateAndSave(int $openingBalanceId): ?self
    {
        $ob = static::find($openingBalanceId);
        if (!$ob) return null;
        $ob->recalcAndPersist();
        return $ob;
    }

    public static function recalculate(?int $openingBalanceId = null): ?self
    {
        if (empty($openingBalanceId)) return null;
        return static::recalculateAndSave($openingBalanceId);
    }
}
