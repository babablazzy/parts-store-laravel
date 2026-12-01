<?php

namespace App\Services\Media;

use App\Contracts\MediaStorage;
use App\Data\StoredMedia;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Signed server-side uploads to Cloudinary's REST API. The API secret is used
 * only to compute request signatures and is never sent to the browser.
 */
class CloudinaryMediaStorage implements MediaStorage
{
    public function __construct(
        private string $cloudName,
        private string $apiKey,
        private string $apiSecret,
        private string $rootFolder,
    ) {}

    public function store(UploadedFile $file, string $folder): StoredMedia
    {
        $params = [
            'folder' => trim("{$this->rootFolder}/{$folder}", '/'),
            'timestamp' => time(),
        ];

        try {
            $response = Http::timeout(60)
                ->attach('file', $file->getContent(), $file->getClientOriginalName())
                ->post($this->endpoint('upload'), [...$params, 'api_key' => $this->apiKey, 'signature' => $this->sign($params)])
                ->throw()
                ->json();
        } catch (RequestException $exception) {
            throw new RuntimeException('The image could not be uploaded to Cloudinary.', previous: $exception);
        }

        return new StoredMedia(
            disk: $this->disk(),
            url: $response['secure_url'],
            publicId: $response['public_id'],
            resourceType: $response['resource_type'] ?? 'image',
            width: $response['width'] ?? null,
            height: $response['height'] ?? null,
            format: $response['format'] ?? null,
            bytes: $response['bytes'] ?? null,
        );
    }

    public function delete(string $reference): void
    {
        $params = ['public_id' => $reference, 'timestamp' => time()];

        Http::timeout(30)
            ->asForm()
            ->post($this->endpoint('destroy'), [...$params, 'api_key' => $this->apiKey, 'signature' => $this->sign($params)])
            ->throw();
    }

    public function disk(): string
    {
        return 'cloudinary';
    }

    private function endpoint(string $action): string
    {
        return "https://api.cloudinary.com/v1_1/{$this->cloudName}/image/{$action}";
    }

    /**
     * Cloudinary signature: SHA-1 of the alphabetically sorted parameters followed by the secret.
     *
     * @param  array<string, string|int>  $params
     */
    private function sign(array $params): string
    {
        ksort($params);

        $payload = collect($params)->map(fn (string|int $value, string $key): string => "{$key}={$value}")->implode('&');

        return sha1($payload.$this->apiSecret);
    }
}
