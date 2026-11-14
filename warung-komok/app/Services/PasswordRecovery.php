<?php

namespace App\Services;

use App\AccountLockReason;
use App\AuditAction;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PasswordRecovery
{
    public function __construct(private AccountAudit $audit) {}

    /** @return array{target: User, url: string, expires_at: CarbonImmutable} */
    public function issue(User $actor, User $target, ?string $ipAddress, string $confirmedPhone): array
    {
        return DB::transaction(function () use ($actor, $target, $ipAddress, $confirmedPhone): array {
            $users = User::query()->whereKey([$actor->id, $target->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $currentActor = $users->get($actor->id);
            $currentTarget = $users->get($target->id);
            abort_unless($currentActor && $currentTarget, 404);
            Gate::forUser($currentActor)->authorize('resetPassword', $currentTarget);
            if ($confirmedPhone !== $currentTarget->phone) {
                throw ValidationException::withMessages(['phone_confirmed' => 'Nomor telepon berubah. Periksa kembali akun dan konfirmasi nomor tujuan.']);
            }

            return $this->issueLocked($currentActor, $currentTarget, $ipAddress);
        });
    }

    /** @param array{full_name: string, username: string, phone: string} $data
     * @return array{target: User, url: string, expires_at: CarbonImmutable}
     */
    public function createStaff(User $actor, array $data, ?string $ipAddress): array
    {
        return DB::transaction(function () use ($actor, $data, $ipAddress): array {
            $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($currentActor)->authorize('create', User::class);
            $target = new User(['full_name' => $data['full_name'], 'username' => $data['username'], 'phone' => $data['phone'],
                'password' => bin2hex(random_bytes(32))]);
            $target->role = UserRole::Staf;
            $target->locked_at = now();
            $target->lock_reason = AccountLockReason::Reset;
            $target->save();
            $this->audit->recordForTarget($currentActor, $target, AuditAction::StaffCreated, $ipAddress);

            return $this->issueLocked($currentActor, $target, $ipAddress);
        });
    }

    public function usableToken(string $token): ?PasswordResetToken
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }
        $record = PasswordResetToken::query()->with('user')->where('token_hash', hash('sha256', $token))->first();
        if ($record === null || ! $this->usable($record, $record->user)) {
            return null;
        }
        $latestId = PasswordResetToken::query()->where('user_id', $record->user_id)->max('id');

        return (int) $latestId === (int) $record->id ? $record : null;
    }

    public function consume(string $token, string $password, ?string $ipAddress): User
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $this->invalid();
        }
        $hash = hash('sha256', $token);
        $targetId = PasswordResetToken::query()->where('token_hash', $hash)->value('user_id');
        if ($targetId === null) {
            $this->invalid();
        }

        return DB::transaction(function () use ($hash, $targetId, $password, $ipAddress): User {
            $target = User::query()->lockForUpdate()->find($targetId);
            $record = PasswordResetToken::query()->where('user_id', $targetId)->where('token_hash', $hash)->lockForUpdate()->first();
            $latest = PasswordResetToken::query()->where('user_id', $targetId)->orderByDesc('id')->lockForUpdate()->first();
            if ($record === null || ! $this->usable($record, $target) || $latest?->id !== $record->id) {
                $this->invalid();
            }
            $target->password = $password;
            $target->locked_at = null;
            $target->lock_reason = null;
            $target->save();
            $target->sessions()->delete();
            $record->used_at = now();
            $record->save();
            $target->passwordResetTokens()->whereNull('used_at')->delete();
            $this->audit->recordForTarget(null, $target, AuditAction::PasswordReset, $ipAddress);

            return $target;
        });
    }

    /** @return array{target: User, url: string, expires_at: CarbonImmutable} */
    private function issueLocked(User $actor, User $target, ?string $ipAddress): array
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = CarbonImmutable::now()->addHour();
        $target->locked_at = now();
        $target->lock_reason = AccountLockReason::Reset;
        $target->save();
        $target->sessions()->delete();
        $target->passwordResetTokens()->whereNull('used_at')->delete();
        PasswordResetToken::query()->forceCreate(['user_id' => $target->id, 'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt, 'used_at' => null, 'created_by' => $actor->id]);
        $this->audit->recordForTarget($actor, $target, AuditAction::PasswordLinkIssued, $ipAddress);

        return ['target' => $target, 'expires_at' => $expiresAt,
            'url' => rtrim(config('app.url'), '/').route('password.reset', ['token' => $token], absolute: false)];
    }

    private function usable(PasswordResetToken $record, ?User $target): bool
    {
        return $target !== null && in_array($target->role, [UserRole::Pembeli, UserRole::Staf], true)
            && $target->lock_reason !== AccountLockReason::Blocked
            && (! $target->isLocked() || $target->lock_reason === AccountLockReason::Reset)
            && $record->used_at === null && $record->expires_at->isFuture();
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['link' => 'Link tidak berlaku. Minta link baru kepada petugas.']);
    }
}
