<?php

namespace App\Services\Media;

use App\Contracts\MediaStorage;
use App\Data\StoredMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Development fallback: stores images on the "public" disk
 * (run `php artisan storage:link` once so they are web-accessible).
 */
class LocalMediaStorage implements MediaStorage
{
    public function store(UploadedFile $file, string $folder): StoredMedia
    {
        $path = $file->store("media/{$folder}", 'public');
        $dimensions = @getimagesize($file->getRealPath()) ?: [null, null];

        return new StoredMedia(
            disk: $this->disk(),
            // Relative to the site root so it works on any host (resolved with asset() when displayed).
            url: 'storage/'.$path,
            path: $path,
            width: $dimensions[0],
            height: $dimensions[1],
            format: strtolower($file->extension()),
            bytes: $file->getSize(),
        );
    }

    public function delete(string $reference): void
    {
        Storage::disk('public')->delete($reference);
    }

    public function disk(): string
    {
        return 'local';
    }
}
