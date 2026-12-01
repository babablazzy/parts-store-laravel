<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Conversation;
use App\Models\User;

/**
 * A customer sees only their own conversations; support staff see all.
 */
class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->user_id === $user->id || $user->hasPermission(Permission::ManageSupportChat);
    }

    public function reply(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    public function manage(User $user, Conversation $conversation): bool
    {
        return $user->hasPermission(Permission::ManageSupportChat);
    }
}
