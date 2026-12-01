<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Mail\ResendWebhookHandler;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Resend delivery events (delivered, bounced, complained, ...). Rejected unless the Svix signature is valid.
 */
class ResendWebhookController extends Controller
{
    public function __invoke(Request $request, ResendWebhookHandler $handler): Response
    {
        if (! $handler->hasValidSignature($request)) {
            Log::notice('Rejected an email webhook with an invalid signature.', ['ip' => $request->ip()]);

            return response('Invalid signature', 401);
        }

        $handler->handle((string) $request->header('svix-id'), (array) $request->json()->all());

        return response('OK', 200);
    }
}
