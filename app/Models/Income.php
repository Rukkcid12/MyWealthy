<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Income extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'opening_balance_id',
        'income_type_id',
        'transaction_date',
        'amount',
        'description',
        'bank_id',    
    ];

    protected $casts = [
        'transaction_date' => 'date',      
        'amount'           => 'decimal:2',
    ];

    /**
     * Global scope per user + event hooks
     */
    protected static function booted(): void
    {
        // Filter data per user login
        static::addGlobalScope('name', function (Builder $builder) {
            if (Auth::check()) {
                $builder->where($builder->qualifyColumn('user_id'), Auth::id());
            }
        });

        // Set user_id otomatis saat create
        static::creating(function (self $m) {
            if (Auth::check()) $m->user_id = Auth::id();
        });

        // Recalc saldo akun setelah create
        static::created(function (self $m) {
            if ($m->opening_balance_id) {
                \App\Models\OpeningBalance::recalculateAndSave((int) $m->opening_balance_id);
            }
        });

        // Recalc jika pindah akun / update nominal / tanggal
        static::updated(function (self $m) {
            $oldId = (int) $m->getOriginal('opening_balance_id');
            $newId = (int) $m->opening_balance_id;

            if ($oldId && $oldId !== $newId) {
                \App\Models\OpeningBalance::recalculateAndSave($oldId);
            }
            if ($newId) {
                \App\Models\OpeningBalance::recalculateAndSave($newId);
            }
        });

        // Recalc saat soft delete
        static::deleted(function (self $m) {
            if ($m->opening_balance_id) {
                \App\Models\OpeningBalance::recalculateAndSave((int) $m->opening_balance_id);
            }
        });

        // Recalc saat restore
        static::restored(function (self $m) {
            if ($m->opening_balance_id) {
                \App\Models\OpeningBalance::recalculateAndSave((int) $m->opening_balance_id);
            }
        });

        // Recalc saat force delete
        static::forceDeleted(function (self $m) {
            if ($m->opening_balance_id) {
                \App\Models\OpeningBalance::recalculateAndSave((int) $m->opening_balance_id);
            }
        });
    }

    /* =========================
       Relationships
       ========================= */
    public function openingBalance()
    {
        return $this->belongsTo(\App\Models\OpeningBalance::class);
    }

    public function incomeType()
    {
        return $this->belongsTo(IncomeType::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
