<?php

namespace App\Models;

use App\Support\CurrentAmount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashReceipt extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'receivable_id',
        'opening_balance_id',
        'paid_at',
        'amount',
        'reference',
        'note',
    ];

    protected $casts = [
        'paid_at' => 'date',
        'amount'  => 'decimal:2',
    ];

    protected static function booted()
    {
        // opening_balance_id di cash_receipts adalah akun penerima pembayaran.
        $afterChange = function (self $model): void {
            if ($model->opening_balance_id) {
                CurrentAmount::sync((int) $model->opening_balance_id);
            }
        };

        static::created($afterChange);
        static::deleted($afterChange);

        static::updated(function (self $model) use ($afterChange) {
            if ($model->wasChanged('opening_balance_id')) {
                $oldOpeningId = $model->getOriginal('opening_balance_id');
                if ($oldOpeningId) {
                    CurrentAmount::sync((int) $oldOpeningId);
                }
            }

            $afterChange($model);
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function receivable(): BelongsTo
    {
        return $this->belongsTo(Receivable::class);
    }

    public function bankid(): BelongsTo
    {
        return $this->belongsTo(CashBank::class, 'bank_id');
    }

    public function openingBalance()
    {
        return $this->belongsTo(OpeningBalance::class, 'opening_balance_id');
    }
}
