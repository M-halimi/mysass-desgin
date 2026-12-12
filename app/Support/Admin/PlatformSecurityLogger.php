<?php

namespace App\Support\Admin;

use App\Models\PlatformSecurityEvent;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PlatformSecurityLogger
{
    /** @param array<string, mixed> $metadata */
    public function record(
        ?User $actor,
        string $event,
        ?string $subjectType = null,
        int|string|null $subjectId = null,
        ?int $workspaceId = null,
        array $metadata = [],
    ): PlatformSecurityEvent {
        if (! preg_match('/^[a-z][a-z0-9_.-]{0,119}$/', $event)) {
            throw new InvalidArgumentException('Security event names must use a bounded lowercase identifier.');
        }

        foreach ($metadata as $key => $value) {
            if (! preg_match('/^[a-z][a-z0-9_]{0,63}$/', $key)
                || preg_match('/password|token|secret|credential|reference|payload|receipt|content|email/i', $key)
                || (! is_bool($value) && ! is_int($value) && ! is_string($value) && $value !== null)
                || (is_string($value) && mb_strlen($value) > 200)) {
                throw new InvalidArgumentException('Security event metadata must be bounded and non-sensitive.');
            }
        }

        $eventRecord = PlatformSecurityEvent::query()->create([
            'event_id' => (string) Str::uuid(),
            'actor_user_id' => $actor?->getKey(),
            'workspace_id' => $workspaceId,
            'event' => $event,
            'outcome' => 'succeeded',
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);

        return $eventRecord;
    }
}
