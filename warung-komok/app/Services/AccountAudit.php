<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;

class AccountAudit
{
    public function record(User $actor, AuditAction $action, ?string $ipAddress, ?int $count = null): void
    {
        $this->recordForTarget($actor, $actor, $action, $ipAddress, $count);
    }

    public function recordForTarget(?User $actor, User $target, AuditAction $action, ?string $ipAddress, ?int $count = null): void
    {
        AuditLog::query()->forceCreate([
            'actor_id' => $actor?->id, 'actor_username' => $actor?->username ?? 'pengunjung', 'actor_role' => $actor?->role->value ?? 'pengunjung',
            'action' => $action, 'target_type' => 'user', 'target_id' => (string) $target->id,
            'target_label' => $target->username, 'metadata' => $count === null ? null : ['count' => $count],
            'ip_address' => $ipAddress, 'created_at' => now(),
        ]);
    }
}
