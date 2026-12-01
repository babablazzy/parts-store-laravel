<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use App\Rules\PersonName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public const string PHONE_PATTERN = '/^\+?[0-9][0-9\s\-()]{6,19}$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->email) ? mb_strtolower(trim($this->email)) : $this->email,
            'first_name' => is_string($this->first_name) ? trim($this->first_name) : $this->first_name,
            'last_name' => is_string($this->last_name) ? trim($this->last_name) : $this->last_name,
            'phone' => is_string($this->phone) ? trim($this->phone) : $this->phone,
            'country_code' => is_string($this->country_code) ? strtoupper(trim($this->country_code)) : $this->country_code,
        ]);
    }

    /**
     * Only these fields are accepted; anything else (such as "role") is ignored.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100', new PersonName],
            'last_name' => ['required', 'string', 'max:100', new PersonName],
            'email' => ['required', 'string', 'email:rfc,strict', 'max:255', Rule::unique(User::class, 'email')],
            'phone' => ['required', 'string', 'regex:'.self::PHONE_PATTERN],
            'country_code' => ['required', 'string', 'size:2', Rule::in(array_keys(config('countries.list')))],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists. Sign in instead, or reset your password.',
            'phone.regex' => 'Enter a valid phone number, including the country code if outside Nigeria.',
            'country_code.in' => 'Choose a country from the list.',
        ];
    }
}
