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

    /**
     * Recalc helper: terima array id akun (boleh duplikat/null),
     * unikkan lalu panggil recalc untuk masing-masing.
     */
    protected static function recalcAccounts(array $ids): void
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$ids) return;

        OpeningBalance::whereKey($ids)->get()->each->recalcAndPersist();
    }

    protected static function booted()
    {
        // CREATE / UPDATE
        static::saved(function (self $model) {
            $ids = [
                $model->from_bank_id,
                $model->to_bank_id,
            ];

            // jika akun berubah pada update, ikutkan akun lama juga
            if ($model->wasChanged('from_bank_id')) {
                $ids[] = $model->getOriginal('from_bank_id');
            }
            if ($model->wasChanged('to_bank_id')) {
                $ids[] = $model->getOriginal('to_bank_id');
            }

            static::recalcAccounts($ids);
        });

        // DELETE (hard/soft)
        static::deleted(function (self $model) {
            static::recalcAccounts([
                $model->getOriginal('from_bank_id') ?? $model->from_bank_id,
                $model->getOriginal('to_bank_id')   ?? $model->to_bank_id,
            ]);
        });

        // RESTORED — daftar hanya jika SoftDeletes dipakai
        if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive(static::class), true)) {
            static::restored(function (self $model) {
                static::recalcAccounts([
                    $model->from_bank_id,
                    $model->to_bank_id,
                ]);
            });
        }
    }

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
