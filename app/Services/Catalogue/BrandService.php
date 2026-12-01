<?php

namespace App\Services\Catalogue;

use App\Enums\RecordStatus;
use App\Models\Brand;
use App\Services\AuditLogger;
use App\Support\SlugGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BrandService
{
    public const string REMOVE_BRAND = 'none';

    public function __construct(private TaxonomyImageService $images, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  Validated brand form data.
     */
    public function save(Brand $brand, array $data, ?UploadedFile $logo): Brand
    {
        $isNew = ! $brand->exists;
        $oldReference = $brand->logo_reference;
        $uploaded = $logo ? $this->images->store($logo, 'brands') : null;

        $brand->fill(Arr::only($data, ['name', 'description', 'seo_title', 'meta_description', 'status', 'is_featured']));
        $brand->slug = SlugGenerator::unique(Brand::class, filled($data['slug'] ?? null) ? $data['slug'] : $data['name'], $brand->id);

        if ($uploaded) {
            $brand->logo = $uploaded['url'];
            $brand->logo_reference = $uploaded['reference'];
        } elseif (! empty($data['remove_logo'])) {
            $brand->logo = null;
            $brand->logo_reference = null;
        }

        $brand->save();

        if ($oldReference && $oldReference !== $brand->logo_reference) {
            $this->images->delete($oldReference);
        }

        $this->audit->log($isNew ? 'brand.created' : 'brand.updated', $brand, ($isNew ? 'Created' : 'Updated')." brand {$brand->name}.");

        return $brand;
    }

    public function changeStatus(Brand $brand, RecordStatus $status): void
    {
        $brand->update(['status' => $status]);

        $this->audit->log("brand.status.{$status->value}", $brand, "Set brand {$brand->name} to {$status->label()}.");
    }

    /**
     * Delete a brand. Products must be explicitly moved to another brand or
     * explicitly left without a brand ($reassignTo = REMOVE_BRAND).
     *
     * @throws ValidationException
     */
    public function delete(Brand $brand, Brand|string|null $reassignTo): void
    {
        $productCount = $brand->products()->count();

        if ($productCount > 0 && $reassignTo === null) {
            throw ValidationException::withMessages([
                'reassign_to' => "This brand has {$productCount} products. Choose another brand for them, or choose to remove the brand from them.",
            ]);
        }

        if ($reassignTo instanceof Brand && $reassignTo->is($brand)) {
            throw ValidationException::withMessages(['reassign_to' => 'Choose a different brand.']);
        }

        $name = $brand->name;
        $reference = $brand->logo_reference;

        DB::transaction(function () use ($brand, $reassignTo): void {
            $brand->products()->update(['brand_id' => $reassignTo instanceof Brand ? $reassignTo->id : null]);
            $brand->delete();
        });

        $this->images->delete($reference);
        $this->audit->log('brand.deleted', null, "Deleted brand {$name}.", [
            'brand_id' => $brand->id,
            'moved_products' => $productCount,
            'moved_to' => $reassignTo instanceof Brand ? $reassignTo->id : $reassignTo,
        ]);
    }
}
