<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * One admin-editable setting. Read and write through SettingsStore, which
 * encrypts secrets and keeps the cached copy in sync.
 */
#[Fillable(['key', 'value', 'is_encrypted', 'updated_by'])]
#[Hidden(['value'])]
class Setting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_encrypted' => 'boolean'];
    }
}
