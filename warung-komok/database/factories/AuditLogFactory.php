<?php

namespace Database\Factories;

use App\AuditAction;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return ['actor_id' => null, 'actor_username' => 'sistem', 'actor_role' => 'sistem', 'action' => AuditAction::OwnerSeeded, 'target_type' => 'user', 'target_id' => null, 'target_label' => 'Akun uji', 'metadata' => null, 'ip_address' => null, 'created_at' => now()];
    }
}
