<?php

namespace App\Policies;

use App\Models\NoteCategory;
use App\Models\User;

class NoteCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, NoteCategory $noteCategory): bool
    {
        return $user->id === $noteCategory->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, NoteCategory $noteCategory): bool
    {
        return $user->id === $noteCategory->user_id;
    }

    public function delete(User $user, NoteCategory $noteCategory): bool
    {
        return $user->id === $noteCategory->user_id;
    }
}
