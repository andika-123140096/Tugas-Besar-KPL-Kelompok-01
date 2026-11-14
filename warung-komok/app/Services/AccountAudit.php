<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;

class AccountAudit
{
    public function settingsUpdated(User $actor, int $previousFee, int $shippingFee, bool $qrisChanged, ?string $ipAddress): void
    {
        AuditLog::query()->forceCreate([
            'actor_id' => $actor->id, 'actor_username' => $actor->username, 'actor_role' => $actor->role->value,
            'action' => AuditAction::SettingsUpdated, 'target_type' => 'store_settings', 'target_id' => '1',
            'target_label' => 'Warung Komok', 'metadata' => ['previous_shipping_fee' => $previousFee, 'shipping_fee' => $shippingFee, 'qris_changed' => $qrisChanged],
            'ip_address' => $ipAddress, 'created_at' => now(),
        ]);
    }

    public function record(User $actor, AuditAction $action, ?string $ipAddress, ?int $count = null): void
    {
        $this->recordForTarget($actor, $actor, $action, $ipAddress, $count);
    }

    public function recordForTarget(?User $actor, User $target, AuditAction $action, ?string $ipAddress, ?int $count = null, ?string $reason = null): void
    {
        $metadata = [];
        if ($count !== null) {
            $metadata['count'] = $count;
        }
        if ($reason !== null) {
            $metadata['reason'] = $reason;
        }
        AuditLog::query()->forceCreate([
            'actor_id' => $actor?->id, 'actor_username' => $actor?->username ?? 'pengunjung', 'actor_role' => $actor?->role->value ?? 'pengunjung',
            'action' => $action, 'target_type' => 'user', 'target_id' => (string) $target->id,
            'target_label' => $target->username, 'metadata' => $metadata ?: null,
            'ip_address' => $ipAddress, 'created_at' => now(),
        ]);
    }
}
