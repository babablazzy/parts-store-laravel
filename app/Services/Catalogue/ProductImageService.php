<?php

namespace App\Services\Catalogue;

use App\Contracts\MediaStorage;
use App\Data\StoredMedia;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Uploads, orders, labels and removes product images.
 */
class ProductImageService
{
    public function __construct(private MediaStorage $storage) {}

    /**
     * Upload new files before the database transaction starts, so a slow or
     * failed upload never holds a transaction open.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, StoredMedia>
     */
    public function upload(array $files): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                $stored[] = $this->storage->store($file, 'products');
            }
        } catch (Throwable $exception) {
            $this->discardUploads($stored);

            throw $exception;
        }

        return $stored;
    }

    /**
     * Apply alt text, order, removals, new uploads and the primary image.
     * Image IDs must already be validated as belonging to this product.
     *
     * @param  array<int|string, array{alt_text?: ?string, sort_order?: int|string, remove?: bool|string}>  $existing
     * @param  array<int, StoredMedia>  $uploads
     * @param  array<int, ?string>  $uploadAltTexts
     * @return array<int, ProductImage> Images removed from the product (delete their files after commit).
     */
    public function sync(Product $product, array $existing, array $uploads, array $uploadAltTexts, ?string $primary): array
    {
        $images = $product->images()->get()->keyBy('id');
        $removed = [];
        $ordered = collect();

        foreach ($images as $id => $image) {
            $input = $existing[$id] ?? [];

            if (filter_var($input['remove'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $removed[] = $image;

                continue;
            }

            $image->alt_text = $input['alt_text'] ?? $image->alt_text;
            $ordered->push(['key' => "existing-{$id}", 'model' => $image, 'position' => (int) ($input['sort_order'] ?? $image->sort_order)]);
        }

        foreach ($uploads as $index => $media) {
            $ordered->push([
                'key' => "new-{$index}",
                'model' => new ProductImage([...$media->toImageAttributes(), 'alt_text' => $uploadAltTexts[$index] ?? null]),
                'position' => PHP_INT_MAX - count($uploads) + $index,
            ]);
        }

        $ordered = $ordered->sortBy('position')->values();
        $ordered = $this->movePrimaryFirst($ordered, $primary);

        foreach ($removed as $image) {
            $image->delete();
        }

        foreach ($ordered as $position => $entry) {
            $image = $entry['model'];
            $image->sort_order = $position;
            $image->alt_text = filled($image->alt_text) ? $image->alt_text : $product->name;
            $image->product()->associate($product);
            $image->save();
        }

        return $removed;
    }

    /**
     * Permanently delete stored files, skipping any still used by another image
     * row (duplicated products share their source product's media).
     *
     * @param  iterable<int, ProductImage>  $images
     */
    public function deleteFiles(iterable $images): void
    {
        foreach ($images as $image) {
            $reference = match ($image->disk) {
                'cloudinary' => $image->cloudinary_public_id,
                'local' => $image->path,
                default => null,
            };

            if ($reference === null || $image->disk !== $this->storage->disk()) {
                continue;
            }

            $column = $image->disk === 'cloudinary' ? 'cloudinary_public_id' : 'path';

            if (ProductImage::query()->where($column, $reference)->exists()) {
                continue;
            }

            try {
                $this->storage->delete($reference);
            } catch (Throwable $exception) {
                Log::warning('Could not delete product image file.', ['reference' => $reference, 'error' => $exception->getMessage()]);
            }
        }
    }

    /**
     * @param  array<int, StoredMedia>  $uploads
     */
    public function discardUploads(array $uploads): void
    {
        foreach ($uploads as $media) {
            try {
                $this->storage->delete($media->publicId ?? $media->path);
            } catch (Throwable) {
                // Best effort clean-up of an upload that was never saved.
            }
        }
    }

    /**
     * @param  Collection<int, array{key: string, model: ProductImage, position: int}>  $ordered
     * @return Collection<int, array{key: string, model: ProductImage, position: int}>
     */
    private function movePrimaryFirst(Collection $ordered, ?string $primary): Collection
    {
        if ($primary === null) {
            return $ordered;
        }

        $primaryIndex = $ordered->search(fn (array $entry): bool => $entry['key'] === $primary);

        if ($primaryIndex === false) {
            return $ordered;
        }

        $primaryEntry = $ordered->pull($primaryIndex);

        return $ordered->prepend($primaryEntry)->values();
    }
}
