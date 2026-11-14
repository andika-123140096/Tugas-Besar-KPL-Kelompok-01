<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;

class AccountAudit
{
    public function record(User $actor, AuditAction $action, ?string $ipAddress, ?int $count = null): void
    {
        AuditLog::query()->forceCreate([
            'actor_id' => $actor->id, 'actor_username' => $actor->username, 'actor_role' => $actor->role->value,
            'action' => $action, 'target_type' => 'user', 'target_id' => (string) $actor->id,
            'target_label' => $actor->username, 'metadata' => $count === null ? null : ['count' => $count],
            'ip_address' => $ipAddress, 'created_at' => now(),
        ]);
    }
}
