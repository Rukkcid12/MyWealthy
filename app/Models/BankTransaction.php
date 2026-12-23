<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only projection of a source transaction's effect on one bank account. */
class BankTransaction extends Model
{
    protected $table = 'bank_tran';

    protected $guarded = ['*'];

    protected $casts = [
        'transaction_date' => 'date',
        'entry_at' => 'datetime',
        'nominal' => 'decimal:2',
    ];
}
