<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function view(?User $user, Message $message): bool
    {
        if ($user === null) {
            return false;
        }

        return $message->conversation->user_one_id === $user->id
            || $message->conversation->user_two_id === $user->id;
    }

    public function create(User $user, Conversation $conversation): bool
    {
        return $conversation->user_one_id === $user->id || $conversation->user_two_id === $user->id;
    }

    public function update(User $user, Message $message): bool
    {
        return $user->id === $message->sender_id;
    }

    public function delete(User $user, Message $message): bool
    {
        return $user->id === $message->sender_id;
    }
}
