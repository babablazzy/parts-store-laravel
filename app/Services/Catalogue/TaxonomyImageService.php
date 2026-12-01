<?php

namespace App\Services\Catalogue;

use App\Contracts\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Single-image uploads for categories (image) and brands (logo).
 */
class TaxonomyImageService
{
    public function __construct(private MediaStorage $storage) {}

    /**
     * @return array{url: string, reference: string}
     */
    public function store(UploadedFile $file, string $folder): array
    {
        $media = $this->storage->store($file, $folder);

        return [
            'url' => $media->url,
            'reference' => $media->disk.':'.($media->publicId ?? $media->path),
        ];
    }

    public function delete(?string $reference): void
    {
        if (blank($reference) || ! str_contains($reference, ':')) {
            return;
        }

        [$disk, $path] = explode(':', $reference, 2);

        if ($disk !== $this->storage->disk()) {
            return;
        }

        try {
            $this->storage->delete($path);
        } catch (Throwable $exception) {
            Log::warning('Could not delete catalogue image.', ['reference' => $reference, 'error' => $exception->getMessage()]);
        }
    }
}
