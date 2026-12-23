<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model: BalanceAdjustment
 * Menyimpan penyesuaian saldo (plus/minus) untuk OpeningBalance.
 * Observer memperbarui jurnal bank dan saldo bulanan setelah perubahan.
 */
class BalanceAdjustment extends Model
{
    /* ----------------------------------------------------------
     | Mass assignment & casting
     |----------------------------------------------------------*/
    protected $table = 'balances_adjustments';

    protected $fillable = [
        'user_id',
        'bank_id',
        'opening_balance_id',
        'reason',
        'adjustment_date',
        'amount',
        'direction',
    ];

    protected $casts = [
        'adjustment_date'  => 'date',
        'amount'           => 'decimal:2',
    ];

    /* ----------------------------------------------------------
     | Relasi
     |----------------------------------------------------------*/
    /** OpeningBalance yang disesuaikan */
    public function openingBalance(): BelongsTo
    {
        return $this->belongsTo(OpeningBalance::class, 'opening_balance_id');
    }

    /* ----------------------------------------------------------
     | Accessors
     |----------------------------------------------------------*/
    /**
     * Dapatkan saldo akhir (current_amount) dari OpeningBalance yang terkait.
     * Digunakan untuk kolom "Saldo Setelah" di view.
     */
    public function getResultingAmountAttribute(): float
    {
        // Mengakses current_amount dari relasi yang sudah dimuat.
        return (float) ($this->openingBalance->current_amount ?? 0.0);
    }

}
