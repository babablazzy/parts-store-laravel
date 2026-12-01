<?php

namespace App\Services\Shipping\Gig;

use App\Exceptions\ShippingProviderException;
use App\Exceptions\ShippingProviderTimeoutException;
use App\Models\ShippingProviderRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * HTTP client for the GIG Logistics third-party API
 * (OpenAPI: dev-thirdpartynode.theagilitysystems.com/docs).
 *
 * - Signs in with POST /login (merchant email + password) and sends the token
 *   in the documented "access-token" header. The token is cached and renewed
 *   once on a 401.
 * - Every response uses the documented envelope {message, apiId, status, data}.
 * - Read-only calls are retried on connection errors; booking calls never are.
 * - Each call is logged to shipping_provider_requests with personal details,
 *   credentials and tokens removed.
 */
class GigClient
{
    public const string PROVIDER = 'gig';

    /**
     * Keys whose values are never written to logs.
     *
     * @var array<int, string>
     */
    private const array REDACT = [
        'password', 'email', 'access-token', 'accessToken', 'token', 'Token', 'SenderName', 'SenderPhoneNumber', 'SenderAddress',
        'InputtedSenderAddress', 'ReceiverName', 'ReceiverPhoneNumber', 'ReceiverAltPhoneNumber', 'ReceiverEmail', 'ReceiverAddress',
        'InputtedReceiverAddress', 'PhoneNumber', 'Email', 'CustomerCode', 'ReceiverCompanyName',
    ];

    public function isConfigured(): bool
    {
        return (bool) config('services.gig.enabled')
            && filled(config('services.gig.base_url'))
            && filled(config('services.gig.email'))
            && filled(config('services.gig.password'));
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array{order_id?: ?int, shipment_id?: ?int}  $context
     * @return array<string, mixed>|list<mixed>|null The "data" member of the envelope.
     *
     * @throws ShippingProviderException
     */
    public function get(string $operation, string $path, array $query = [], array $context = []): mixed
    {
        return $this->send($operation, 'GET', $path, $query, $context, retry: true);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array{order_id?: ?int, shipment_id?: ?int}  $context
     * @param  bool  $retry  Only for calls that are safe to repeat (quotes). Never for bookings.
     * @return array<string, mixed>|list<mixed>|null
     *
     * @throws ShippingProviderException
     */
    public function post(string $operation, string $path, array $body, array $context = [], bool $retry = false): mixed
    {
        return $this->send($operation, 'POST', $path, $body, $context, $retry);
    }

    public function forgetToken(): void
    {
        Cache::forget($this->tokenCacheKey());
    }

    /**
     * Sign in and return the access token (cached for 50 minutes).
     *
     * @throws ShippingProviderException
     */
    public function token(): string
    {
        $cached = Cache::get($this->tokenCacheKey());

        if (is_string($cached) && $cached !== '') {
            return decrypt($cached);
        }

        $data = $this->send('login', 'POST', '/login', [
            'email' => (string) config('services.gig.email'),
            'password' => (string) config('services.gig.password'),
        ], [], retry: true, authenticated: false);

        $token = $this->findToken(is_array($data) ? $data : []);

        if ($token === null) {
            throw new ShippingProviderException('GIG Logistics sign-in succeeded but no access token was found in the response. Check the API account.');
        }

        // Encrypted so the token is not readable in the database cache table.
        Cache::put($this->tokenCacheKey(), encrypt($token), now()->addMinutes(50));

        return $token;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array{order_id?: ?int, shipment_id?: ?int}  $context
     *
     * @throws ShippingProviderException
     */
    private function send(string $operation, string $method, string $path, array $payload, array $context, bool $retry, bool $authenticated = true, bool $renewed = false): mixed
    {
        if (! $this->isConfigured()) {
            throw new ShippingProviderException('GIG Logistics is not set up. Add the API credentials in Admin → Settings.');
        }

        $started = microtime(true);
        $response = null;
        $error = null;

        try {
            $request = $this->http($authenticated ? $this->token() : null, $retry);
            $response = $method === 'GET' ? $request->get($path, $payload) : $request->post($path, $payload);
        } catch (ConnectionException $exception) {
            $error = $exception->getMessage();
        }

        $this->log($operation, $method, $path, $payload, $response, $error, $context, $started);

        if ($response === null) {
            throw new ShippingProviderTimeoutException('GIG Logistics did not respond in time. Nothing was changed on our side.');
        }

        if ($response->status() === 401 && $authenticated && ! $renewed) {
            $this->forgetToken();

            return $this->send($operation, $method, $path, $payload, $context, $retry, $authenticated, renewed: true);
        }

        if ($response->failed() || ($response->json('status') !== null && (int) $response->json('status') >= 400)) {
            $message = (string) ($response->json('message') ?: 'Request failed with HTTP '.$response->status());

            throw new ShippingProviderException('GIG Logistics: '.mb_substr($message, 0, 250));
        }

        return $response->json('data');
    }

    private function http(?string $token, bool $retry): PendingRequest
    {
        $request = Http::baseUrl(rtrim((string) config('services.gig.base_url'), '/'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.gig.timeout', 20));

        if ($token !== null) {
            $request = $request->withHeaders(['access-token' => $token]);
        }

        return $retry
            ? $request->retry(2, 500, fn (Throwable $exception): bool => $exception instanceof ConnectionException, throw: false)
            : $request;
    }

    /**
     * The login response's token field name is not described in the published
     * schema ("data" is an untyped object), so look for the usual names.
     *
     * @param  array<string, mixed>  $data
     */
    private function findToken(array $data): ?string
    {
        foreach (['access-token', 'accessToken', 'access_token', 'token', 'Token', 'AccessToken'] as $key) {
            $value = Arr::get($data, $key);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array{order_id?: ?int, shipment_id?: ?int}  $context
     */
    private function log(string $operation, string $method, string $path, array $payload, ?Response $response, ?string $error, array $context, float $started): void
    {
        try {
            ShippingProviderRequest::create([
                'provider' => self::PROVIDER,
                'operation' => $operation,
                'shipment_id' => $context['shipment_id'] ?? null,
                'order_id' => $context['order_id'] ?? null,
                'method' => $method,
                'endpoint' => mb_substr($path, 0, 255),
                'status_code' => $response?->status(),
                'successful' => $response !== null && $response->successful(),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'provider_request_id' => $response ? mb_substr((string) $response->json('apiId'), 0, 100) ?: null : null,
                'request_summary' => self::redact($payload),
                'response_summary' => $response ? self::redact(['message' => $response->json('message'), 'status' => $response->json('status'), 'data' => self::truncate($response->json('data'))]) : null,
                'error' => $error ? mb_substr($error, 0, 500) : null,
            ]);
        } catch (Throwable $exception) {
            Log::warning('Could not record a GIG Logistics API call.', ['operation' => $operation, 'message' => $exception->getMessage()]);
        }
    }

    /**
     * @return array<mixed>|mixed
     */
    public static function redact(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $clean = [];

        foreach ($value as $key => $item) {
            $clean[$key] = is_string($key) && in_array($key, self::REDACT, true) ? '[redacted]' : self::redact($item);
        }

        return $clean;
    }

    /**
     * Keep log rows small: long lists are cut to their first entries.
     */
    private static function truncate(mixed $value, int $depth = 0): mixed
    {
        if (! is_array($value) || $depth > 4) {
            return is_string($value) ? mb_substr($value, 0, 300) : $value;
        }

        $value = array_is_list($value) ? array_slice($value, 0, 5) : $value;

        return array_map(fn (mixed $item): mixed => self::truncate($item, $depth + 1), $value);
    }

    private function tokenCacheKey(): string
    {
        return 'gig.token.'.sha1((string) config('services.gig.base_url').'|'.config('services.gig.email'));
    }
}
