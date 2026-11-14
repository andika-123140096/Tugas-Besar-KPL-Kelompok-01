<?php

namespace App\Services;

use App\AuditAction;
use App\Models\User;
use App\Models\UserSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountSessions
{
    public function __construct(private AccountAudit $audit) {}

    public function handle(User $actor, string $sessionId): string
    {
        return hash_hmac('sha256', 'account-session|'.$actor->id.'|'.$sessionId, config('app.key'));
    }

    public function listing(User $actor, string $currentId): Collection
    {
        return $this->active($actor)->orderByDesc('last_activity')->get()->map(fn (UserSession $session): array => [
            'handle' => $this->handle($actor, $session->getKey()), 'current' => $session->getKey() === $currentId,
            'device' => $this->device($session->user_agent ?? ''), 'ip' => $session->ip_address ?? 'Tidak diketahui',
            'last_active' => CarbonImmutable::createFromTimestamp($session->last_activity)->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB',
        ]);
    }

    public function revoke(User $actor, string $password, string $currentId, ?string $handle, ?string $ipAddress): int
    {
        return DB::transaction(function () use ($actor, $password, $currentId, $handle, $ipAddress): int {
            $current = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_if($current->isLocked(), 403);
            if (! Hash::check($password, $current->password)) {
                throw ValidationException::withMessages(['current_password' => 'Password saat ini tidak sesuai.']);
            }
            if ($handle !== null) {
                $target = $this->active($current)->get()->first(fn (UserSession $session): bool => hash_equals($this->handle($current, $session->getKey()), $handle));
                abort_if($target === null, 404);
                Gate::forUser($current)->authorize('delete', $target);
                $count = $this->active($current)->whereKey($target->getKey())->where('id', '!=', $currentId)->delete();
                abort_unless($count === 1, 404);
            } else {
                $count = UserSession::query()->where('user_id', $current->id)->where('id', '!=', $currentId)->delete();
            }
            if ($count > 0) {
                $this->audit->record($current, $handle === null ? AuditAction::SessionOthersRevoked : AuditAction::SessionRevoked, $ipAddress, $count);
            }

            return $count;
        });
    }

    /** @return Builder<UserSession> */
    private function active(User $actor): Builder
    {
        return UserSession::query()->where('user_id', $actor->id)->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->timestamp);
    }

    private function device(string $userAgent): string
    {
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Microsoft Edge', str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Firefox/'), str_contains($userAgent, 'FxiOS/') => 'Firefox',
            str_contains($userAgent, 'Chrome/'), str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari', default => 'Browser tidak dikenal',
        };
        $device = match (true) {
            str_contains($userAgent, 'Android') => 'Android', str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad', str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh') => 'macOS', str_contains($userAgent, 'Linux') => 'Linux', default => 'perangkat tidak dikenal',
        };

        return $browser.' di '.$device;
    }
}
