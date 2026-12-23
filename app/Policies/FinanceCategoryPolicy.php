<?php

namespace App\Policies;

use App\Models\FinanceCategory;
use App\Models\User;

class FinanceCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FinanceCategory $financeCategory): bool
    {
        return $user->id === $financeCategory->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, FinanceCategory $financeCategory): bool
    {
        return $user->id === $financeCategory->user_id;
    }

    public function delete(User $user, FinanceCategory $financeCategory): bool
    {
        return $user->id === $financeCategory->user_id;
    }
}
