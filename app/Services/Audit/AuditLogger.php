<?php

namespace App\Services\Audit;

use App\Models\AuditEvent;
use Illuminate\Support\Str;

class AuditLogger
{
    public function record(
        string $event,
        ?string $subjectType = null,
        int|string|null $subjectId = null,
        array $metadata = [],
        ?string $correlationId = null,
    ): AuditEvent {
        $request = request();

        return AuditEvent::query()->create([
            'actor_user_id' => auth()->id(),
            'event' => $event,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId === null ? null : (string) $subjectId,
            'correlation_id' => $correlationId ?? (string) Str::uuid(),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
