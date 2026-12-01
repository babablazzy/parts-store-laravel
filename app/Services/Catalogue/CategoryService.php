<?php

namespace App\Services\Catalogue;

use App\Enums\RecordStatus;
use App\Models\Category;
use App\Services\AuditLogger;
use App\Support\SlugGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function __construct(private TaxonomyImageService $images, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  Validated category form data.
     */
    public function save(Category $category, array $data, ?UploadedFile $image): Category
    {
        $isNew = ! $category->exists;
        $oldReference = $category->image_reference;
        $uploaded = $image ? $this->images->store($image, 'categories') : null;

        $category->fill(Arr::only($data, ['parent_id', 'name', 'description', 'seo_title', 'meta_description', 'status', 'sort_order']));
        $category->slug = SlugGenerator::unique(Category::class, filled($data['slug'] ?? null) ? $data['slug'] : $data['name'], $category->id);

        if ($uploaded) {
            $category->image = $uploaded['url'];
            $category->image_reference = $uploaded['reference'];
        } elseif (! empty($data['remove_image'])) {
            $category->image = null;
            $category->image_reference = null;
        }

        $category->save();

        if ($oldReference && $oldReference !== $category->image_reference) {
            $this->images->delete($oldReference);
        }

        $this->audit->log($isNew ? 'category.created' : 'category.updated', $category, ($isNew ? 'Created' : 'Updated')." category {$category->name}.");

        return $category;
    }

    public function changeStatus(Category $category, RecordStatus $status): void
    {
        $category->update(['status' => $status]);

        $this->audit->log("category.status.{$status->value}", $category, "Set category {$category->name} to {$status->label()}.");
    }

    /**
     * Delete a category. Its products must be moved to another category first
     * (or as part of this call); sub-categories move up to its parent.
     *
     * @throws ValidationException
     */
    public function delete(Category $category, ?Category $reassignTo): void
    {
        $productCount = $category->products()->count();

        if ($productCount > 0 && $reassignTo === null) {
            throw ValidationException::withMessages([
                'reassign_to' => "This category has {$productCount} products. Choose a category to move them to before deleting.",
            ]);
        }

        if ($reassignTo && ($reassignTo->is($category) || in_array($reassignTo->id, $category->descendantIds(), true))) {
            throw ValidationException::withMessages(['reassign_to' => 'Choose a category outside the one being deleted.']);
        }

        $name = $category->name;
        $reference = $category->image_reference;

        DB::transaction(function () use ($category, $reassignTo): void {
            if ($reassignTo) {
                $category->products()->update(['category_id' => $reassignTo->id]);
            }

            $category->children()->update(['parent_id' => $category->parent_id]);
            $category->delete();
        });

        $this->images->delete($reference);
        $this->audit->log('category.deleted', null, "Deleted category {$name}.", [
            'category_id' => $category->id,
            'moved_products' => $productCount,
            'moved_to' => $reassignTo?->id,
        ]);
    }
}
