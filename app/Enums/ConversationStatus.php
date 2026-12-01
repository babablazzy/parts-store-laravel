<?php

namespace App\Enums;

enum ConversationStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Resolved => 'Resolved',
        };
    }

    public function badgeColor(): string
    {
        return $this === self::Open ? 'brand' : 'slate';
    }
}
