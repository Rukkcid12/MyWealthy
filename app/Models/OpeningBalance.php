<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\BankLedger;
use App\Support\CurrentAmount;

/**
 * Model: OpeningBalance (Saldo Awal)
 *
 * Catatan penting:
 * - Kolom saldo awal:   opening_amount
 * - Kolom saldo berjalan: current_amount
 * - current_amount dihitung dari:
 *      opening_amount
 *    + balance_adjustments
 *    + total income yg memengaruhi kas
 *    - total expense yg memengaruhi kas
 *    + transfer masuk
 *    - transfer keluar
 *    - Receivbles
 *    + Payables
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
            $user = Auth::user();

            // Default current_amount mengikuti opening_amount bila masih null
            if (is_null($model->current_amount)) {
                $model->current_amount = $model->opening_amount;
            }
        });
        static::created(fn (self $model) => CurrentAmount::sync((int) $model->id));
        static::updated(fn (self $model) => CurrentAmount::sync((int) $model->id));
        static::deleted(fn (self $model) => CurrentAmount::sync((int) $model->id));
    }

    /* ============================================================
     | 3) RELATIONS
     |============================================================*/
    /** Pemilik saldo (user) */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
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

    /* ============================================================
     | 5) Perhitungan saldo (tanpa menyimpan)
     |    -> computeCurrentAmount()
     |    Menggabungkan income, expense, adjustment, fund transfer.
     |============================================================*/
    public function computeCurrentAmount(): float
    {
        if (BankLedger::available()) {
            return CurrentAmount::compute((int) $this->id);
        }

        $bankId = $this->bank_id;
        $obId   = $this->id;
        $from    = $this->effective_date?->format('Y-m-d') ?? '1970-01-01';
        $open    = (float) ($this->opening_amount ?? 0);
        $UserId = $this->user_id;

        // Helper untuk memilih kolom yang ada di tabel
        $pick = function (string $tbl, array $cands) {
            foreach ($cands as $c) {
                if (Schema::hasColumn($tbl, $c)) return $c;
            }
            return null;
        };
        // Helper untuk scope umum (user_id, tanggal, deleted_at)
        $scope = function ($q, string $tbl, string $from, $UserId) {
            if (Schema::hasColumn($tbl, 'user_id'))          $q->where('user_id', $UserId);
            if (Schema::hasColumn($tbl, 'transaction_date'))  $q->whereDate('transaction_date', '>=', $from);
            if (Schema::hasColumn($tbl, 'adjustment_date'))  $q->whereDate('adjustment_date', '>=', $from);
            if (Schema::hasColumn($tbl, 'deleted_at'))       $q->whereNull('deleted_at');
            return $q;
        };

        /* ---------- INCOME (yang memengaruhi kas) ---------- */
        $inc = 0.0;
        $tbl = 'incomes';
        $amtCol = $pick($tbl, ['amount']);
        if (Schema::hasTable($tbl) && $amtCol) {
            $q = DB::table($tbl)->where('bank_id', $bankId);
            $inc = (float) $scope($q, $tbl, $from, $UserId)->sum($amtCol);
        }

        /* ---------- EXPENSE (yang memengaruhi kas) ---------- */
        $exp = 0.0;
        $tbl = 'expenses';
        $amtCol = $pick($tbl, ['amount']);
        if (Schema::hasTable($tbl) && $amtCol) {
            $q = DB::table($tbl)->where('bank_id', $bankId);
            $exp = (float) $scope($q, $tbl, $from, $UserId)->sum($amtCol);
        }

        /* ---------- ADJUSTMENTS (net: plus - minus) ---------- */
        $adjNet = 0.0;
        $tbl = 'balances_adjustments';
        $amtCol = $pick($tbl, ['amount', 'value', 'nominal']);
        if (Schema::hasTable($tbl) && $amtCol) {

            $base = fn() => DB::table($tbl)->where('opening_balance_id', $obId);


            $dirCol    = $pick($tbl, ['direction', 'arah', 'type', 'kind']);

            if ($dirCol) {
                $plusKeys  = ['plus'];
                $minusKeys = ['minus'];
                $plus  = (float) $scope($base(), $tbl, $from, $UserId)->whereIn($dirCol, $plusKeys)->sum($amtCol);
                $minus = (float) $scope($base(), $tbl, $from, $UserId)->whereIn($dirCol, $minusKeys)->sum($amtCol);
                $adjNet = $plus - $minus;
            } else {
                // Fallback jika tidak ada kolom penentu arah
                $adjNet = (float) $scope($base(), $tbl, $from, $UserId)->sum($amtCol);
            }
        }


        /* ---------- FUND TRANSFERS (masuk & keluar) ---------- */
        $inTf  = 0.0;
        $outTf = 0.0;
        $tbl = 'fund_transfers';
        $amtCol = $pick($tbl, ['amount']);
        if (Schema::hasTable($tbl) && $amtCol) {

            $toCol   = $pick($tbl, ['to_bank_id', 'to_account_id']);
            $fromCol = $pick($tbl, ['from_bank_id', 'from_account_id']);

            if ($toCol && $fromCol) {
                $inQ  = DB::table($tbl)->where($toCol, $bankId);
                $outQ = DB::table($tbl)->where($fromCol, $bankId);

                $inTf  = (float) $scope($inQ, $tbl, $from, $UserId)->sum($amtCol);
                $outTf = (float) $scope($outQ, $tbl, $from, $UserId)->sum($amtCol);
            }
        }

        /* ---------- TOTAL ---------- */
        return round($open + $adjNet + $inc - $exp + $inTf - $outTf, 2);
    }

    /* ============================================================
     | 6) Perhitungan + simpan (persist)
     |============================================================*/
    public function recalcAndPersist(): void
    {
        if (BankLedger::available()) {
            CurrentAmount::sync((int) $this->id);
            $this->refresh();
            return;
        }

        $value = $this->computeCurrentAmount();

        if (Schema::connection($this->getConnectionName())->hasColumn($this->getTable(), 'current_amount')) {
            $this->update(['current_amount' => $value]);
        } else {
            $this->current_amount = $value;
        }
    }

    /* ============================================================
     | 7) Static helper untuk kompatibilitas
     |============================================================*/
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
