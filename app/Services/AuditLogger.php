<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Records important administrative actions (who did what, to which record, from where).
 */
class AuditLogger
{
    public function __construct(private Request $request) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(string $action, ?Model $subject, string $description, array $properties = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => $this->request->user()?->id,
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'description' => mb_substr($description, 0, 500),
            'properties' => $properties ?: null,
            'ip_address' => $this->request->ip(),
        ]);
    }
}
