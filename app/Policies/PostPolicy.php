<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function view(?User $user, Post $post): bool
    {
        if ($user !== null && $user->hasBlockRelationWith($post->user)) {
            return false;
        }

        return $post->canView($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Post $post): bool
    {
        if ($post->isPagePost()) {
            return $post->page?->canManage($user) ?? false;
        }

        if ($user->id === $post->user_id) {
            return true;
        }

        return false;
    }

    public function delete(User $user, Post $post): bool
    {
        if ($post->isPagePost()) {
            return $post->page?->canManage($user) ?? false;
        }

        if ($user->id === $post->user_id) {
            return true;
        }

        return false;
    }
}
