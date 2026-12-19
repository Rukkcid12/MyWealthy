<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Gift extends Model
{
    protected $fillable = [
        'user_id',
        'gift_person_id',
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
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(GiftPerson::class, 'gift_person_id');
    }

    // RECEIVED -> punya 1 balasan GIVEN
    public function reply(): HasOne
    {
        return $this->hasOne(self::class, 'reply_to_gift_id', 'id');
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

        return $this->relationLoaded('reply')
            ? (bool) $this->reply
            : $this->reply()->exists();
    }

    public function statusLabel(): string
    {
        if (!$this->isReceived()) return '-';
        return $this->isReplied() ? 'Sudah dibalas' : 'Belum dibalas';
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
