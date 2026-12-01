<?php

namespace App\Http\Requests\Account;

use App\Enums\AddressType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Country-aware address validation: postal codes are required and format
 * checked only for countries that use them (see config/countries.php).
 */
class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'country_code' => is_string($this->country_code) ? strtoupper(trim($this->country_code)) : $this->country_code,
            'postal_code' => is_string($this->postal_code) ? strtoupper(trim($this->postal_code)) : $this->postal_code,
            'is_default_shipping' => $this->boolean('is_default_shipping'),
            'is_default_billing' => $this->boolean('is_default_billing'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $country = (string) $this->input('country_code');
        $postalRequired = in_array($country, config('countries.postal_code_required'), true);

        return [
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'regex:'.RegisterRequest::PHONE_PATTERN],
            'country_code' => ['required', 'string', 'size:2', Rule::in(array_keys(config('countries.list')))],
            'state' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => [$postalRequired ? 'required' : 'nullable', 'string', 'max:20', $this->postalCodeFormat($country)],
            'street_address' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(AddressType::class)],
            'is_default_shipping' => ['boolean'],
            'is_default_billing' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'country_code.in' => 'Choose a country from the list.',
            'postal_code.required' => 'A postal code is required for addresses in this country.',
            'phone.regex' => 'Enter a valid phone number, including the country code if outside Nigeria.',
        ];
    }

    /**
     * Address columns only (default flags are handled separately).
     *
     * @return array<string, mixed>
     */
    public function addressData(): array
    {
        return collect($this->validated())->except(['is_default_shipping', 'is_default_billing'])->all();
    }

    private function postalCodeFormat(string $country): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($country): void {
            $pattern = config("countries.postal_code_patterns.{$country}");

            if ($pattern && filled($value) && ! preg_match($pattern, (string) $value)) {
                $fail('Enter a valid postal code for '.config("countries.list.{$country}").'.');
            }
        };
    }
}
