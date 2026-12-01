<?php

namespace App\Services\Catalogue;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Inventory\InventoryService;
use App\Support\SlugGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Creates, updates, duplicates and changes the status of products.
 */
class ProductService
{
    /**
     * Product columns that come straight from the validated form.
     *
     * @var array<int, string>
     */
    private const array ATTRIBUTES = [
        'name', 'sku', 'mpn', 'product_type_id', 'brand_id', 'category_id', 'short_description', 'description',
        'price', 'cost_price', 'sale_price', 'currency', 'low_stock_threshold', 'allow_backorders',
        'weight', 'length', 'width', 'height', 'package_type', 'package_quantity', 'is_fragile', 'handling_notes',
        'ships_internationally', 'hs_code', 'country_of_origin', 'condition', 'warranty_months',
        'warranty_information', 'seo_title', 'meta_description', 'canonical_url', 'status', 'is_featured',
    ];

    public function __construct(
        private ProductSpecificationService $specifications,
        private ProductImageService $images,
        private InventoryService $inventory,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Validated product form data.
     * @param  array<int, UploadedFile>  $newImages
     */
    public function create(array $data, array $newImages, ?User $user): Product
    {
        $product = new Product;
        $openingStock = (int) ($data['stock_quantity'] ?? 0);

        $this->save($product, $data, $newImages, function (Product $product) use ($openingStock, $user): void {
            if ($openingStock > 0) {
                $product->forceFill(['stock_quantity' => $openingStock])->saveQuietly();
                $this->inventory->recordOpeningStock($product, $openingStock, $user);
            }
        });

        $this->audit->log('product.created', $product, "Created product {$product->name} ({$product->sku}).");

        return $product;
    }

    /**
     * @param  array<string, mixed>  $data  Validated product form data.
     * @param  array<int, UploadedFile>  $newImages
     */
    public function update(Product $product, array $data, array $newImages): Product
    {
        $before = $product->only(['name', 'sku', 'price', 'sale_price', 'status', 'slug']);

        $this->save($product, $data, $newImages);

        $changes = collect($product->only(array_keys($before)))
            ->map(fn ($value) => $value instanceof \BackedEnum ? $value->value : $value)
            ->diffAssoc(collect($before)->map(fn ($value) => $value instanceof \BackedEnum ? $value->value : $value));

        $this->audit->log('product.updated', $product, "Updated product {$product->name} ({$product->sku}).", ['changed' => $changes->keys()->all()]);

        return $product;
    }

    public function duplicate(Product $source, ?User $user): Product
    {
        $copy = DB::transaction(function () use ($source): Product {
            $source->loadMissing(['specifications', 'compatibilities', 'images']);

            $copy = $source->replicate(['slug', 'sku', 'stock_quantity', 'published_at', 'status', 'is_featured']);
            $copy->name = "{$source->name} (Copy)";
            $copy->slug = SlugGenerator::unique(Product::class, $copy->name);
            $copy->sku = $this->uniqueCopySku($source->sku);
            $copy->stock_quantity = 0;
            $copy->status = ProductStatus::Draft;
            $copy->is_featured = false;
            $copy->save();

            foreach ($source->specifications as $specification) {
                $copy->specifications()->create($specification->replicate(['product_id'])->getAttributes());
            }

            foreach ($source->compatibilities as $compatibility) {
                $copy->compatibilities()->create($compatibility->replicate(['product_id'])->getAttributes());
            }

            // Image rows point at the same stored files; files are only deleted when no row uses them.
            foreach ($source->images as $image) {
                $copy->images()->create($image->replicate(['product_id'])->getAttributes());
            }

            return $copy;
        });

        $this->audit->log('product.duplicated', $copy, "Duplicated {$source->sku} as draft {$copy->sku}.", ['source_id' => $source->id]);

        return $copy;
    }

    public function changeStatus(Product $product, ProductStatus $status): void
    {
        $previous = $product->status;
        $product->update(['status' => $status]);

        $this->audit->log("product.status.{$status->value}", $product, "Changed {$product->sku} from {$previous->label()} to {$status->label()}.");
    }

    public function delete(Product $product): void
    {
        $images = $product->images()->get();
        $label = "{$product->name} ({$product->sku})";

        DB::transaction(fn () => $product->delete());

        $this->images->deleteFiles($images);
        $this->audit->log('product.deleted', null, "Deleted product {$label}.", ['product_id' => $product->id, 'sku' => $product->sku]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $newImages
     * @param  (callable(Product): void)|null  $afterSave
     */
    private function save(Product $product, array $data, array $newImages, ?callable $afterSave = null): void
    {
        $uploads = $this->images->upload($newImages);

        try {
            $removedImages = DB::transaction(function () use ($product, $data, $uploads, $afterSave): array {
                $product->fill(Arr::only($data, self::ATTRIBUTES));
                $product->currency ??= config('store.currency');
                $product->slug = SlugGenerator::unique(Product::class, filled($data['slug'] ?? null) ? $data['slug'] : $data['name'], $product->id);
                $product->save();

                if ($afterSave) {
                    $afterSave($product);
                }

                $this->specifications->sync($product, ProductType::find($product->product_type_id), $data['specifications'] ?? []);
                $this->syncCompatibilities($product, $data['compatibilities'] ?? []);

                return $this->images->sync(
                    $product,
                    $data['images'] ?? [],
                    $uploads,
                    $data['new_image_alts'] ?? [],
                    $data['primary_image'] ?? null,
                );
            });
        } catch (Throwable $exception) {
            $this->images->discardUploads($uploads);

            throw $exception;
        }

        $this->images->deleteFiles($removedImages);
    }

    /**
     * @param  array<int, array<string, ?string>>  $rows
     */
    private function syncCompatibilities(Product $product, array $rows): void
    {
        $product->compatibilities()->delete();

        $rows = collect($rows)
            ->filter(fn (array $row): bool => filled($row['model_number'] ?? null))
            ->map(fn (array $row): array => Arr::only($row, [
                'manufacturer', 'equipment_type', 'model_number', 'panel_model', 'chassis_number', 'board_number', 'notes',
            ]));

        $product->compatibilities()->createMany($rows->all());
    }

    private function uniqueCopySku(string $sku): string
    {
        $suffix = 1;

        do {
            $candidate = mb_substr($sku, 0, 56)."-COPY{$suffix}";
            $suffix++;
        } while (Product::query()->where('sku', $candidate)->exists());

        return $candidate;
    }
}
