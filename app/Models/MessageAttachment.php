<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file sent in chat. Images go to the media store (Cloudinary or the public
 * disk); other files stay on the private disk and are downloaded through an
 * authorised route.
 */
#[Fillable(['message_id', 'disk', 'path', 'url', 'original_name', 'mime_type', 'size', 'width', 'height'])]
#[Hidden(['path', 'disk'])]
class MessageAttachment extends Model
{
    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
