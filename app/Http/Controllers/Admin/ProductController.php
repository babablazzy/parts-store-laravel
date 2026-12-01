<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InventoryMovementType;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductIndexRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\Admin\AdminProductQuery;
use App\Services\Catalogue\ProductService;
use App\Services\Catalogue\ProductSpecificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(ProductIndexRequest $request, AdminProductQuery $query): View
    {
        Gate::authorize('viewAny', Product::class);

        return view('admin.products.index', [
            'products' => $query->paginate($request->validated()),
            'filters' => $request->validated(),
            ...$this->taxonomyOptions(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product(['status' => ProductStatus::Draft, 'currency' => config('store.currency'), 'condition' => 'new']),
            'specificationValues' => [],
            ...$this->formOptions(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated(), $request->file('new_images', []), $request->user());

        return redirect()->route('admin.products.edit', $product)->with('toast', "{$product->name} was created.");
    }

    public function show(Product $product): View
    {
        Gate::authorize('viewInAdmin', $product);

        $product->load(['brand', 'category', 'productType', 'images', 'specifications', 'compatibilities']);

        return view('admin.products.show', [
            'product' => $product,
            'movements' => $product->inventoryMovements()->with('user:id,name')->paginate(15),
            'adjustmentTypes' => InventoryMovementType::adjustmentOptions(),
        ]);
    }

    public function edit(Product $product, ProductSpecificationService $specifications): View
    {
        Gate::authorize('update', $product);

        $product->load(['images', 'compatibilities']);

        return view('admin.products.form', [
            'product' => $product,
            'specificationValues' => $specifications->formValues($product),
            ...$this->formOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated(), $request->file('new_images', []));

        return redirect()->route('admin.products.edit', $product)->with('toast', 'Product saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $name = $product->name;
        $this->products->delete($product);

        return redirect()->route('admin.products.index')->with('toast', "{$name} was deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function taxonomyOptions(): array
    {
        return [
            'categoryOptions' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'brandOptions' => Brand::query()->orderBy('name')->pluck('name', 'id'),
            'typeOptions' => ProductType::query()->orderBy('name')->pluck('name', 'id'),
        ];
    }

    /**
     * Options and specification field definitions for every product type,
     * so the form can switch fields instantly when the type changes.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        $types = ProductType::query()
            ->where(fn ($query) => $query->active())
            ->orWhereIn('id', Product::query()->select('product_type_id')->whereNotNull('product_type_id')->distinct())
            ->with(['activeSpecificationFields.options'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return [
            ...$this->taxonomyOptions(),
            'typeDefinitions' => $types->mapWithKeys(fn (ProductType $type): array => [
                $type->id => $type->activeSpecificationFields->map->toFormDefinition()->values()->all(),
            ]),
            'typeOptions' => $types->pluck('name', 'id'),
            'categoryOptions' => Category::query()->with('parent:id,name')->orderBy('name')->get()
                ->mapWithKeys(fn (Category $category): array => [$category->id => $category->parent ? "{$category->parent->name} › {$category->name}" : $category->name])
                ->sort(),
        ];
    }
}
