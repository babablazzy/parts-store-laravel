<?php

use App\Enums\Permission;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
| Private channels only: customers may join their own conversations; support
| staff may join any conversation and the inbox feed. Nothing is broadcast on
| public channels.
*/

Broadcast::channel('App.Models.User.{id}', fn (User $user, int $id): bool => $user->id === $id);

Broadcast::channel('conversations.{conversation}', fn (User $user, Conversation $conversation): bool => $user->is_active !== false
    && ($conversation->user_id === $user->id || $user->hasPermission(Permission::ManageSupportChat)));

Broadcast::channel('support.inbox', fn (User $user): bool => $user->is_active !== false && $user->hasPermission(Permission::ManageSupportChat));
