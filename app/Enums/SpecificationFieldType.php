<?php

namespace App\Enums;

enum SpecificationFieldType: string
{
    case Text = 'text';
    case Number = 'number';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case Select = 'select';
    case MultiSelect = 'multi_select';
    case Measurement = 'measurement';
    case LongText = 'long_text';

    /**
     * Separator used to store multi-select values in a single text column.
     */
    public const string MULTI_VALUE_SEPARATOR = ', ';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Number => 'Whole number',
            self::Decimal => 'Decimal',
            self::Boolean => 'Yes / No',
            self::Select => 'Select (one option)',
            self::MultiSelect => 'Multi-select',
            self::Measurement => 'Measurement with unit',
            self::LongText => 'Long text',
        };
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::Select, self::MultiSelect], true);
    }

    public function hasUnit(): bool
    {
        return in_array($this, [self::Number, self::Decimal, self::Measurement], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
