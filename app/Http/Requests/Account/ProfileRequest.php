<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use App\Rules\PersonName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => is_string($this->email) ? mb_strtolower(trim($this->email)) : $this->email]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100', new PersonName],
            'last_name' => ['required', 'string', 'max:100', new PersonName],
            'email' => ['required', 'string', 'email:rfc,strict', 'max:255', Rule::unique(User::class, 'email')->ignore($this->user()->id)],
            'phone' => ['required', 'string', 'regex:'.RegisterRequest::PHONE_PATTERN],
            'country_code' => ['required', 'string', 'size:2', Rule::in(array_keys(config('countries.list')))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Another account already uses this email address.',
            'phone.regex' => 'Enter a valid phone number, including the country code if outside Nigeria.',
        ];
    }
}
