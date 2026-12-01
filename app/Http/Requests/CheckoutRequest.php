<?php

namespace App\Http\Requests;

use App\Http\Requests\Account\RegisterRequest;
use App\Rules\PersonName;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Contact, address and delivery details for placing an order (guests and
 * customers). Amounts are never accepted from the browser.
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $upper = fn (mixed $value): mixed => is_string($value) ? strtoupper(trim($value)) : $value;
        $billing = is_array($this->billing) ? $this->billing : [];

        $this->merge([
            'email' => is_string($this->email) ? mb_strtolower(trim($this->email)) : $this->email,
            'country_code' => $upper($this->country_code),
            'postal_code' => $upper($this->postal_code),
            'coupon_code' => $upper($this->coupon_code),
            'billing_same_as_shipping' => $this->boolean('billing_same_as_shipping', true),
            'billing' => array_merge($billing, [
                'country_code' => $upper($billing['country_code'] ?? null),
                'postal_code' => $upper($billing['postal_code'] ?? null),
            ]),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $countries = array_keys(config('countries.list'));
        $needsBilling = ! $this->boolean('billing_same_as_shipping', true);
        $billingCountry = (string) data_get($this->input('billing'), 'country_code');

        return [
            'checkout_key' => ['required', 'string', 'uuid'],
            'first_name' => ['required', 'string', 'max:100', new PersonName],
            'last_name' => ['required', 'string', 'max:100', new PersonName],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'regex:'.RegisterRequest::PHONE_PATTERN],
            'country_code' => ['required', 'string', 'size:2', Rule::in($countries)],
            'state' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => [$this->postalRequired((string) $this->input('country_code')) ? 'required' : 'nullable', 'string', 'max:20', $this->postalCodeFormat((string) $this->input('country_code'))],
            'street_address' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'billing_same_as_shipping' => ['boolean'],
            'billing' => ['array'],
            'billing.country_code' => [Rule::requiredIf($needsBilling), 'nullable', 'string', 'size:2', Rule::in($countries)],
            'billing.state' => [Rule::requiredIf($needsBilling), 'nullable', 'string', 'max:100'],
            'billing.city' => [Rule::requiredIf($needsBilling), 'nullable', 'string', 'max:100'],
            'billing.postal_code' => [Rule::requiredIf($needsBilling && $this->postalRequired($billingCountry)), 'nullable', 'string', 'max:20', $this->postalCodeFormat($billingCountry)],
            'billing.street_address' => [Rule::requiredIf($needsBilling), 'nullable', 'string', 'max:255'],
            'billing.address_line_2' => ['nullable', 'string', 'max:255'],
            'shipping_method_id' => ['required', 'integer', Rule::exists('shipping_methods', 'id')->where('is_active', true)],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'delivery_instructions' => ['nullable', 'string', 'max:500'],
            'accept_terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'checkout_key.*' => 'Your checkout session has expired. Refresh the page and try again.',
            'country_code.in' => 'Choose a country from the list.',
            'billing.country_code.in' => 'Choose a billing country from the list.',
            'postal_code.required' => 'A postal code is required for addresses in this country.',
            'phone.regex' => 'Enter a valid phone number, including the country code if outside Nigeria.',
            'shipping_method_id.required' => 'Choose a delivery method.',
            'shipping_method_id.*' => 'Choose a delivery method available for your address.',
            'accept_terms.accepted' => 'Please accept the terms and returns policy to place your order.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'billing.state' => 'billing state',
            'billing.city' => 'billing city',
            'billing.street_address' => 'billing street address',
            'billing.postal_code' => 'billing postal code',
            'billing.country_code' => 'billing country',
        ];
    }

    private function postalRequired(string $country): bool
    {
        return in_array($country, config('countries.postal_code_required'), true);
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
