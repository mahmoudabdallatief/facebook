<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserBlock;

class UserBlockPolicy
{
    public function view(?User $user, UserBlock $block): bool
    {
        return $user !== null && ($block->user_id === $user->id || $block->blocked_user_id === $user->id);
    }

    public function create(User $user, ?User $target = null): bool
    {
        return $target === null || $user->id !== $target->id;
    }

    public function update(User $user, UserBlock $block): bool
    {
        return $block->user_id === $user->id;
    }

    public function delete(User $user, UserBlock $block): bool
    {
        return $block->user_id === $user->id;
    }
}
