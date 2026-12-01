<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Destinations are one per line: "NG" (whole country), "NG:Lagos" (one state/region) or "*" (every other country).
 */
class ShippingZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-shipping') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
            'destinations' => ['required', 'string', 'max:5000', function (string $attribute, mixed $value, Closure $fail): void {
                foreach ($this->lines((string) $value) as $line) {
                    $country = strtoupper(trim(explode(':', $line, 2)[0]));

                    if ($country !== '*' && ! array_key_exists($country, config('countries.list'))) {
                        $fail("“{$line}” is not a valid destination. Use a 2-letter country code such as NG, optionally followed by :State.");
                    }
                }
            }],
        ];
    }

    /**
     * @return array<int, array{0: ?string, 1: ?string}>
     */
    public function destinations(): array
    {
        return collect($this->lines((string) $this->validated('destinations')))
            ->map(function (string $line): array {
                [$country, $region] = array_pad(explode(':', $line, 2), 2, null);
                $country = strtoupper(trim($country));
                $region = $region !== null && trim($region) !== '' ? mb_substr(trim($region), 0, 100) : null;

                return $country === '*' ? [null, null] : [$country, $region];
            })
            ->unique(fn (array $pair): string => implode('|', $pair))
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function lines(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $value) ?: []), fn (string $line): bool => $line !== ''));
    }
}
