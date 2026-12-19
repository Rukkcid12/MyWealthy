<?php

namespace App\Models;

use App\Support\CurrentAmount;
use App\Models\OpeningBalance;
use App\Models\Payable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'payable_id',
        'opening_balance_id', // akun bank yang dipakai untuk membayar
        'bank_id',            // jika kamu butuh bank_id terpisah
        'paid_at',
        'amount',
        'reference',
        'note',
    ];

    protected $casts = [
        'paid_at' => 'date',
        'amount'  => 'decimal:2',
    ];

    /* =========================================================
       RELATIONSHIPS
       ========================================================= */

    public function payable(): BelongsTo
    {
        return $this->belongsTo(Payable::class, 'payable_id');
    }

    public function openingBalance(): BelongsTo
    {
        return $this->belongsTo(OpeningBalance::class, 'opening_balance_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(CashBank::class, 'bank_id');
    }


    /* =========================================================
       MODEL EVENTS
       ========================================================= */

    protected static function booted()
    {
        $afterChange = function (self $model) {

            // Hitung ulang outstanding hutang
            if ($model->payable) {
                $model->payable->refreshStatus();
            }

            // Recalc saldo akun bank yang digunakan untuk membayar
            if ($model->opening_balance_id) {
                CurrentAmount::sync($model->opening_balance_id);
            }
        };

        static::created($afterChange);
        static::deleted($afterChange);

        static::updated(function (self $model) use ($afterChange) {

            // Jika payment pindah ke payable lain → update hutang lama & baru
            if ($model->wasChanged('payable_id')) {

                $oldPayable = Payable::find($model->getOriginal('payable_id'));
                if ($oldPayable) {
                    $oldPayable->refreshStatus();
                }
            }

            // Jika akun bank berubah → recalc dua akun
            if ($model->wasChanged('opening_balance_id')) {

                $oldOpening = $model->getOriginal('opening_balance_id');
                if ($oldOpening) {
                    CurrentAmount::sync($oldOpening);
                }
            }

            $afterChange($model);
        });
    }
}
