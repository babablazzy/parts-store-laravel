<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Enums\StockStatus;
use App\Services\Admin\AdminProductQuery;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends FormRequest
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
            'category_id' => ['nullable', 'integer'],
            'brand_id' => ['nullable', 'integer'],
            'product_type_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'stock' => ['nullable', Rule::enum(StockStatus::class)],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', Rule::in(array_keys(AdminProductQuery::SORTABLE))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
