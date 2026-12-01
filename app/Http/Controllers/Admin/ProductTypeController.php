<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductTypeRequest;
use App\Models\ProductType;
use App\Models\ProductTypeSpecification;
use App\Services\Catalogue\ProductTypeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductTypeController extends Controller
{
    public function __construct(private ProductTypeService $types) {}

    public function index(): View
    {
        return view('admin.product-types.index', [
            'types' => ProductType::query()->withCount(['products', 'activeSpecificationFields'])->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.product-types.form', ['type' => new ProductType(['status' => RecordStatus::Active]), 'fields' => []]);
    }

    public function store(ProductTypeRequest $request): RedirectResponse
    {
        $type = $this->types->save(new ProductType, $request->validated());

        return redirect()->route('admin.product-types.edit', $type)->with('toast', "Product type {$type->name} was created.");
    }

    public function edit(ProductType $productType): View
    {
        $productType->load('specificationFields.options')->loadCount('products');

        return view('admin.product-types.form', [
            'type' => $productType,
            'fields' => $productType->specificationFields->map(fn (ProductTypeSpecification $field): array => [
                'id' => $field->id,
                'label' => $field->label,
                'field_type' => $field->field_type->value,
                'unit' => $field->unit,
                'group' => $field->group,
                'is_required' => $field->is_required,
                'status' => $field->status->value,
                'options' => $field->options->pluck('value')->implode("\n"),
            ])->all(),
        ]);
    }

    public function update(ProductTypeRequest $request, ProductType $productType): RedirectResponse
    {
        $this->types->save($productType, $request->validated());

        return redirect()->route('admin.product-types.edit', $productType)->with('toast', 'Product type saved.');
    }

    public function destroy(ProductType $productType): RedirectResponse
    {
        $this->types->delete($productType);

        return redirect()->route('admin.product-types.index')->with('toast', "{$productType->name} was deleted.");
    }
}
