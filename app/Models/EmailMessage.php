<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One email the app sent (or tried to). "sent" only means the provider
 * accepted it; Resend webhooks move it to delivered, bounced, complained, etc.
 */
#[Fillable([
    'dedupe_key', 'notification', 'recipient', 'subject', 'order_id', 'mailer', 'provider_message_id',
    'status', 'error', 'sent_at', 'last_event_at',
])]
class EmailMessage extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'last_event_at' => 'datetime'];
    }
}
