<?php

namespace App\Data;

/**
 * Result of storing an uploaded file with a MediaStorage driver.
 */
final readonly class StoredMedia
{
    public function __construct(
        public string $disk,
        public string $url,
        public ?string $path = null,
        public ?string $publicId = null,
        public string $resourceType = 'image',
        public ?int $width = null,
        public ?int $height = null,
        public ?string $format = null,
        public ?int $bytes = null,
    ) {}

    /**
     * Column values for a ProductImage row.
     *
     * @return array<string, mixed>
     */
    public function toImageAttributes(): array
    {
        return [
            'disk' => $this->disk,
            'url' => $this->url,
            'path' => $this->path,
            'cloudinary_public_id' => $this->publicId,
            'resource_type' => $this->resourceType,
            'width' => $this->width,
            'height' => $this->height,
            'format' => $this->format,
            'bytes' => $this->bytes,
        ];
    }
}
