<?php

namespace App\Notifications\Concerns;

use App\Services\Mail\EmailDeliveryLog;
use Throwable;

/**
 * Hooks a queued mail notification into the email delivery log: an optional
 * dedupe key stops the same email going out twice, and a final failure after
 * all retries is recorded.
 */
trait TracksEmailDelivery
{
    /**
     * Same key = same email; it is sent at most once.
     */
    public function dedupeKey(): ?string
    {
        return null;
    }

    public function orderId(): ?int
    {
        return null;
    }

    /**
     * Called by the queue after the last retry failed.
     */
    public function failed(Throwable $exception): void
    {
        app(EmailDeliveryLog::class)->markFailed($this, $exception);
    }
}
