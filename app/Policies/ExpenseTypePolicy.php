<?php

namespace App\Policies;

use App\Models\ExpenseType;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ExpenseTypePolicy
{
    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ExpenseType $expenseType): bool
    {
        return $user->id === $expenseType->user_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ExpenseType $expenseType): bool
    {
        return $user->id === $expenseType->user_id;
    }
}
