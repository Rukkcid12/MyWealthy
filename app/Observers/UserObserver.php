<?php

namespace App\Observers;

use App\Models\OpeningBalance;
use App\Models\User;
use App\Support\CurrentAmount;

class UserObserver
{
    public function updated(User $user): void
    {
        if (! $user->wasChanged('name')) return;

        CurrentAmount::syncMany(OpeningBalance::query()
            ->where('user_id', (string) $user->id)->pluck('id')->all());
    }
}
