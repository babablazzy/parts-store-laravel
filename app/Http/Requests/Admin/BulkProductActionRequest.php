<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkProductActionRequest extends FormRequest
{
    public const array ACTIONS = [
        'publish' => 'Publish',
        'unpublish' => 'Move to draft',
        'archive' => 'Archive',
        'restore' => 'Restore to draft',
        'feature' => 'Mark as featured',
        'unfeature' => 'Remove from featured',
        'delete' => 'Delete permanently',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('manage-products');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(array_keys(self::ACTIONS))],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct', Rule::exists('products', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['ids.required' => 'Select at least one product.'];
    }
}
