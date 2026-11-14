<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class LoginAudit
{
    public function record(Request $request, bool $throttled = false): void
    {
        $username = $request->input('username');
        AuditLog::query()->forceCreate([
            'actor_id' => null,
            'actor_username' => is_string($username) ? mb_substr(trim($username), 0, 30) : '',
            'actor_role' => 'pengunjung',
            'action' => AuditAction::LoginFailed,
            'target_type' => null,
            'target_id' => null,
            'target_label' => null,
            'metadata' => ['reason' => $throttled ? 'rate_limited' : 'invalid_credentials'],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }
}
