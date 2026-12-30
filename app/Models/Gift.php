<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gift extends Model
{
    protected $fillable = [
        'user_id',
        'person_id',
        'expense_id',
        'closed_at',
        'direction',          // received | given
        'gift_type',          // cash | item | service (atau string bebas jika kamu mau)
        'gift_date',
        'event',
        'note',
        'estimated_value',
        'reply_to_gift_id',   // given -> received
    ];

    protected $casts = [
        'gift_date' => 'date',
        'estimated_value' => 'integer',
        'closed_at' => 'datetime',
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'person_id');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class)->withTrashed();
    }

    // RECEIVED -> punya 1 balasan GIVEN
    public function reply(): HasOne
    {
        return $this->hasOne(self::class, 'reply_to_gift_id', 'id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'reply_to_gift_id', 'id');
    }

    public function scopeOutstanding($query)
    {
        return $query->where('direction', 'received')->whereNull('reply_to_gift_id')->whereNull('closed_at');
    }

    public function getCodeAttribute(): string
    {
        return 'HD-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    // GIVEN -> balasan dari RECEIVED mana
    public function originalGift(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_gift_id', 'id');
    }

    public function isReceived(): bool
    {
        return $this->direction === 'received';
    }

    public function isReplied(): bool
    {
        if (!$this->isReceived()) return false;

        return $this->replies()->exists();
    }

    public function statusLabel(): string
    {
        if (!$this->isReceived()) return '-';
        if ($this->reply_to_gift_id) return 'Balasan diterima';
        if ($this->closed_at) return 'Selesai';
        return $this->isReplied() ? 'Sudah dibalas, belum impas' : 'Belum dibalas';
    }

    public function giftTypeLabel(): string
    {
        return match ($this->gift_type) {
            'cash' => 'Uang',
            'item' => 'Barang',
            'service' => 'Jasa',
            default => $this->gift_type ?: '-',
        };
    }
}
