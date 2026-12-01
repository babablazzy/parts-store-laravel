<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\Catalogue\ProductSpecificationService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the multi-section product form for both create and update.
 * Specification rules are generated from the selected product type.
 */
class ProductRequest extends FormRequest
{
    public const int MAX_IMAGES = 12;

    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'allow_backorders' => $this->boolean('allow_backorders'),
            'is_featured' => $this->boolean('is_featured'),
            'is_fragile' => $this->boolean('is_fragile'),
            'ships_internationally' => $this->boolean('ships_internationally', true),
            'country_of_origin' => is_string($this->country_of_origin) && $this->country_of_origin !== '' ? strtoupper(trim($this->country_of_origin)) : null,
            'hs_code' => is_string($this->hs_code) ? trim($this->hs_code) : $this->hs_code,
            'sku' => is_string($this->sku) ? trim($this->sku) : $this->sku,
            'slug' => is_string($this->slug) ? trim($this->slug) : $this->slug,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : null;
        $type = ProductType::find($this->integer('product_type_id'));

        return [
            // General information
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($productId)],
            'sku' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._\-\/]+$/', Rule::unique('products', 'sku')->ignore($productId)],
            'mpn' => ['nullable', 'string', 'max:100'],
            'product_type_id' => ['required', 'integer', Rule::exists('product_types', 'id')],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],

            // Pricing
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999', 'decimal:0,2'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999', 'decimal:0,2'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'decimal:0,2', 'lt:price'],
            'currency' => ['required', 'string', 'size:3', Rule::in(array_keys(config('store.currency_symbols')))],

            // Inventory (stock is only set here on create; later changes go through inventory adjustments)
            'stock_quantity' => $productId ? ['prohibited'] : ['nullable', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'allow_backorders' => ['boolean'],

            // Compatibility
            'compatibilities' => ['nullable', 'array', 'max:100'],
            'compatibilities.*.manufacturer' => ['nullable', 'string', 'max:100'],
            'compatibilities.*.equipment_type' => ['nullable', 'string', 'max:100'],
            'compatibilities.*.model_number' => ['required', 'string', 'max:100'],
            'compatibilities.*.panel_model' => ['nullable', 'string', 'max:100'],
            'compatibilities.*.chassis_number' => ['nullable', 'string', 'max:100'],
            'compatibilities.*.board_number' => ['nullable', 'string', 'max:100'],
            'compatibilities.*.notes' => ['nullable', 'string', 'max:1000'],

            // Images
            'images' => ['nullable', 'array'],
            'images.*.alt_text' => ['nullable', 'string', 'max:255'],
            'images.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'images.*.remove' => ['nullable', 'boolean'],
            'new_images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'new_images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=200,min_height=200,max_width=6000,max_height=6000'],
            'new_image_alts' => ['nullable', 'array'],
            'new_image_alts.*' => ['nullable', 'string', 'max:255'],
            'primary_image' => ['nullable', 'string', 'regex:/^(existing|new)-\d+$/'],

            // Shipping
            'weight' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'length' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'width' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'package_type' => ['nullable', 'string', 'max:100'],
            'package_quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'is_fragile' => ['boolean'],
            'handling_notes' => ['nullable', 'string', 'max:255'],
            'ships_internationally' => ['boolean'],
            'hs_code' => ['nullable', 'string', 'max:20', 'regex:/^[0-9.]{4,20}$/'],
            'country_of_origin' => ['nullable', 'string', 'size:2', Rule::in(array_keys(config('countries.list')))],

            // Warranty and condition
            'condition' => ['required', Rule::enum(ProductCondition::class)],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:240'],
            'warranty_information' => ['nullable', 'string', 'max:2000'],

            // SEO
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url:https,http', 'max:2048'],

            // Publishing
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'is_featured' => ['boolean'],

            ...app(ProductSpecificationService::class)->rules($type),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...app(ProductSpecificationService::class)->attributes(ProductType::find($this->integer('product_type_id'))),
            'product_type_id' => 'product type',
            'category_id' => 'category',
            'brand_id' => 'brand',
            'new_images.*' => 'image',
            'compatibilities.*.model_number' => 'model number',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.regex' => 'The SKU may only contain letters, numbers, dots, dashes, slashes and underscores.',
            'slug.regex' => 'The slug may only contain lowercase letters, numbers and single dashes.',
            'sale_price.lt' => 'The sale price must be lower than the selling price.',
            'stock_quantity.prohibited' => 'Change stock with an inventory adjustment so the change is recorded.',
        ];
    }

    /**
     * Image IDs submitted for update or removal must belong to this product,
     * and the total number of images must stay within the limit.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $product = $this->route('product');
                $ownIds = $product instanceof Product ? $product->images()->pluck('id')->all() : [];
                $submittedIds = array_map('intval', array_keys($this->input('images', [])));

                if (array_diff($submittedIds, $ownIds) !== []) {
                    $validator->errors()->add('images', 'One or more images do not belong to this product.');

                    return;
                }

                $kept = collect($this->input('images', []))->reject(fn ($image) => filter_var($image['remove'] ?? false, FILTER_VALIDATE_BOOLEAN))->count();

                if ($kept + count($this->file('new_images', [])) > self::MAX_IMAGES) {
                    $validator->errors()->add('new_images', 'A product can have at most '.self::MAX_IMAGES.' images.');
                }
            },
        ];
    }
}
