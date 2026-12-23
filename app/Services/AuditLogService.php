<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogService
{
    public function record(
        string $action,
        string $resourceType,
        ?string $resourceId = null,
        array $metadata = [],
        ?Request $request = null,
        ?string $actorUserId = null,
        string $applicationCode = 'core',
    ): AuditLog {
        return AuditLog::create([
            'actor_user_id' => $actorUserId ?? $request?->user()?->id,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'application_code' => $applicationCode,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            'metadata' => $metadata,
        ]);
    }
}
