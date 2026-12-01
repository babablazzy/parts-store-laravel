<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Someone read a conversation up to a message (read receipts).
 */
class MessagesRead implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public int $conversationId, public string $readerRole, public int $lastReadMessageId) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel("conversations.{$this->conversationId}")];
    }

    public function broadcastAs(): string
    {
        return 'messages.read';
    }
}
