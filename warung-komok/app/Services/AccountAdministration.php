<?php

namespace App\Services;

use App\AccountLockReason;
use App\AuditAction;
use App\Models\User;
use App\UserRole;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AccountAdministration
{
    public function __construct(private AccountAudit $audit) {}

    /** @param array{q?: ?string, username?: ?string, status?: ?string, page?: int|string} $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function listing(UserRole $role, array $filters): LengthAwarePaginator
    {
        $query = User::query()->where('role', $role);
        if (isset($filters['username']) && $filters['username'] !== '') {
            $query->where('username', $filters['username']);
        }
        if (isset($filters['q']) && $filters['q'] !== '') {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->whereRaw("full_name LIKE ? ESCAPE '!'", [$search])->orWhereRaw("username LIKE ? ESCAPE '!'", [$search]);
            });
        }
        match ($filters['status'] ?? '') {
            'active' => $query->whereNull('locked_at'),
            'reset' => $query->whereNotNull('locked_at')->where('lock_reason', AccountLockReason::Reset),
            'blocked' => $query->whereNotNull('locked_at')->where('lock_reason', AccountLockReason::Blocked),
            default => null,
        };
        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / 20));
        $page = min((int) ($filters['page'] ?? 1), $lastPage);

        return $query->orderByDesc('id')->paginate(20, ['id', 'full_name', 'username', 'phone', 'role', 'locked_at', 'lock_reason', 'created_at'], 'page', $page, $total)->withQueryString();
    }

    public function block(User $actor, User $target, string $reason, ?string $ipAddress): void
    {
        $this->withLockedUsers($actor, $target, function (User $currentActor, User $currentTarget) use ($reason, $ipAddress): void {
            Gate::forUser($currentActor)->authorize('block', $currentTarget);
            if ($currentTarget->isLocked() && $currentTarget->lock_reason === AccountLockReason::Blocked) {
                throw ValidationException::withMessages(['action' => 'Akun ini sudah diblokir.']);
            }
            $currentTarget->locked_at = now();
            $currentTarget->lock_reason = AccountLockReason::Blocked;
            $currentTarget->blocked_reason = $reason;
            $currentTarget->session_version++;
            $currentTarget->save();
            $currentTarget->sessions()->delete();
            $currentTarget->passwordResetTokens()->whereNull('used_at')->delete();
            $this->audit->recordForTarget($currentActor, $currentTarget, AuditAction::CustomerBlocked, $ipAddress, reason: $reason);
        });
    }

    public function unblock(User $actor, User $target, ?string $ipAddress): void
    {
        $this->withLockedUsers($actor, $target, function (User $currentActor, User $currentTarget) use ($ipAddress): void {
            Gate::forUser($currentActor)->authorize('unblock', $currentTarget);
            if (! $currentTarget->isLocked() || $currentTarget->lock_reason !== AccountLockReason::Blocked) {
                throw ValidationException::withMessages(['action' => 'Hanya akun yang diblokir yang dapat dibuka blokirnya.']);
            }
            $currentTarget->locked_at = null;
            $currentTarget->lock_reason = null;
            $currentTarget->blocked_reason = null;
            $currentTarget->session_version++;
            $currentTarget->save();
            $currentTarget->sessions()->delete();
            $currentTarget->passwordResetTokens()->whereNull('used_at')->delete();
            $this->audit->recordForTarget($currentActor, $currentTarget, AuditAction::CustomerUnblocked, $ipAddress);
        });
    }

    public function deleteStaff(User $actor, User $target, string $confirmation, ?string $ipAddress): void
    {
        $this->withLockedUsers($actor, $target, function (User $currentActor, User $currentTarget) use ($confirmation, $ipAddress): void {
            Gate::forUser($currentActor)->authorize('delete', $currentTarget);
            if ($confirmation !== $currentTarget->username) {
                throw ValidationException::withMessages(['confirmation_username' => 'Username konfirmasi harus sama persis dengan akun yang akan dihapus.']);
            }
            $this->audit->recordForTarget($currentActor, $currentTarget, AuditAction::StaffDeleted, $ipAddress);
            $currentTarget->delete();
        });
    }

    private function withLockedUsers(User $actor, User $target, Closure $action): void
    {
        DB::transaction(function () use ($actor, $target, $action): void {
            $users = User::query()->whereKey([$actor->id, $target->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $currentActor = $users->get($actor->id);
            $currentTarget = $users->get($target->id);
            abort_unless($currentActor && $currentTarget, 404);
            $action($currentActor, $currentTarget);
        });
    }
}
