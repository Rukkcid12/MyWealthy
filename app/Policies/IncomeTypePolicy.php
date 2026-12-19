<?php

namespace App\Policies;

use App\Models\User;
use App\Models\IncomeType;

class IncomeTypePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, IncomeType $type): bool
    {
        return (int) $user->id === (int) $type->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, IncomeType $type): bool
    {
        // Izinkan update jika record lama belum punya owner (NULL) agar bisa diklaim.
        if (is_null($type->user_id)) {
            return true;
        }
        return (int) $user->id === (int) $type->user_id;
    }

    public function delete(User $user, IncomeType $type): bool
    {
        return (int) $user->id === (int) $type->user_id;
    }
}
