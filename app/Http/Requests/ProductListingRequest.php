<?php

namespace App\Http\Requests;

use App\Data\ProductFilters;
use App\Enums\ProductSort;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the query string used by the shop, category and brand listings.
 */
class ProductListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'array', 'max:20'],
            'category.*' => ['string', 'max:255'],
            'brand' => ['nullable', 'array', 'max:20'],
            'brand.*' => ['string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:999999999', Rule::when($this->filled('min_price'), 'gte:min_price')],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::enum(ProductSort::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max_price.gte' => 'The maximum price must be greater than or equal to the minimum price.',
        ];
    }

    public function filters(): ProductFilters
    {
        return new ProductFilters(
            search: $this->validated('q'),
            categorySlugs: array_values($this->validated('category') ?? []),
            brandSlugs: array_values($this->validated('brand') ?? []),
            minPrice: $this->validated('min_price'),
            maxPrice: $this->validated('max_price'),
            inStockOnly: $this->boolean('in_stock'),
            sort: ProductSort::tryFrom((string) $this->validated('sort')) ?? (filled($this->validated('q')) ? ProductSort::Relevance : ProductSort::Newest),
        );
    }
}
