<?php

namespace App\Http\Requests\Admin;

use App\Enums\InventoryMovementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('adjustInventory', $this->route('product'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isCorrection = $this->input('type') === InventoryMovementType::Correction->value;

        return [
            'type' => ['required', Rule::in(array_keys(InventoryMovementType::adjustmentOptions()))],
            'quantity' => ['required', 'integer', $isCorrection ? 'min:0' : 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['reason.required' => 'Give a reason so the stock history explains this change.'];
    }

    public function movementType(): InventoryMovementType
    {
        return InventoryMovementType::from($this->validated('type'));
    }
}
