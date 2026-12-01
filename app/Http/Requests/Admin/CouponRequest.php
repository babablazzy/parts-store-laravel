<?php

namespace App\Http\Requests\Admin;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-coupons') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->code)),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($this->route('coupon'))],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'decimal:0,2', 'min:0.01', Rule::when($this->input('type') === CouponType::Percentage->value, ['max:100'], ['max:99999999'])],
            'minimum_order_amount' => ['nullable', 'decimal:0,2', 'min:0'],
            'maximum_discount' => ['nullable', 'decimal:0,2', 'min:0.01'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', Rule::when($this->filled('starts_at'), ['after:starts_at'])],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1'],
            'applies_to' => ['required', Rule::enum(CouponScope::class)],
            'product_ids' => [Rule::requiredIf($this->input('applies_to') === CouponScope::Products->value), 'array'],
            'product_ids.*' => ['integer', Rule::exists('products', 'id')],
            'category_ids' => [Rule::requiredIf($this->input('applies_to') === CouponScope::Categories->value), 'array'],
            'category_ids.*' => ['integer', Rule::exists('categories', 'id')],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Use only letters, numbers, dashes and underscores.',
            'value.max' => 'A percentage discount cannot be more than 100%.',
            'product_ids.required' => 'Choose at least one product.',
            'category_ids.required' => 'Choose at least one category.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function couponData(): array
    {
        return collect($this->validated())->except(['product_ids', 'category_ids'])->all();
    }
}
