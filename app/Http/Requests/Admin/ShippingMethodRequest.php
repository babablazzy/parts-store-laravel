<?php

namespace App\Http\Requests\Admin;

use App\Enums\ShippingMethodType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ShippingMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-shipping') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::slug((string) ($this->code ?: $this->name)),
            'free_shipping_threshold' => $this->filled('free_shipping_threshold') ? $this->free_shipping_threshold : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('shipping_methods', 'code')->ignore($this->route('method'))],
            'type' => ['required', Rule::enum(ShippingMethodType::class)],
            'description' => ['nullable', 'string', 'max:255'],
            'delivery_estimate' => ['nullable', 'string', 'max:100'],
            'base_rate' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
            'per_kg_rate' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
            'free_shipping_threshold' => ['nullable', 'decimal:0,2', 'min:0', 'max:999999999'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
