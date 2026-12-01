<?php

namespace App\Models;

use App\Services\Media\CloudinaryUrl;
use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * disk: "cloudinary" (cloudinary_public_id set), "local" (path on the public disk)
 * or "url" (a full URL or public asset path, e.g. demo placeholders).
 */
#[Fillable([
    'product_id', 'disk', 'url', 'path', 'cloudinary_public_id', 'resource_type',
    'width', 'height', 'format', 'bytes', 'alt_text', 'sort_order',
])]
class ProductImage extends Model
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory;

    /**
     * Display sizes used across the store. Cloudinary images are resized on
     * delivery; other images are served as stored.
     *
     * @var array<string, int>
     */
    public const array SIZES = ['thumb' => 160, 'card' => 480, 'detail' => 1000];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * URL for the given display size.
     */
    public function src(string $size = 'detail'): string
    {
        return match ($this->disk) {
            'cloudinary' => CloudinaryUrl::forImage($this->cloudinary_public_id, self::SIZES[$size] ?? self::SIZES['detail'], $this->format),
            'local' => asset('storage/'.$this->path),
            default => str_starts_with($this->url, 'http') ? $this->url : asset($this->url),
        };
    }

    /**
     * srcset for responsive delivery, or null when the source cannot be resized.
     */
    public function srcset(): ?string
    {
        if ($this->disk !== 'cloudinary') {
            return null;
        }

        return collect(self::SIZES)
            ->map(fn (int $width): string => CloudinaryUrl::forImage($this->cloudinary_public_id, $width, $this->format)." {$width}w")
            ->implode(', ');
    }
}
