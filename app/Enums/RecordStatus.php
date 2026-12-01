<?php

namespace App\Enums;

/**
 * Visibility status for catalogue records such as categories, brands and product types.
 */
enum RecordStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Archived = 'archived';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Inactive => 'amber',
            self::Archived => 'slate',
        };
    }

    /**
     * Statuses an admin can choose directly in a form. Archiving has its own action.
     *
     * @return array<string, string>
     */
    public static function formOptions(): array
    {
        return [self::Active->value => self::Active->label(), self::Inactive->value => self::Inactive->label()];
    }
}
