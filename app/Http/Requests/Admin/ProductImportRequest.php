<?php

namespace App\Http\Requests\Admin;

use App\Services\Import\ProductCsvImporter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('import-export-products');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'mode' => ['required', Rule::in([ProductCsvImporter::MODE_CREATE_ONLY, ProductCsvImporter::MODE_UPDATE_EXISTING])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['file.mimes' => 'Upload a CSV file (.csv).'];
    }
}
