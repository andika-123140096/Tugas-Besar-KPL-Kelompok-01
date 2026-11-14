<?php

namespace App\Services;

use App\AuditAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountSettings
{
    public function __construct(private AccountAudit $audit) {}

    /** @param array{full_name: string, phone: string} $data */
    public function updateProfile(User $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data): void {
            $current = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($current)->authorize('update', $current);
            $current->fill(['full_name' => $data['full_name'], 'phone' => $data['phone']])->save();
        });
    }

    /** @param array{village: string, address: string, delivery_landmark?: ?string} $data */
    public function updateAddress(User $actor, array $data): void
    {
        DB::transaction(function () use ($actor, $data): void {
            $current = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($current)->authorize('manageAddress', $current);
            $area = config('service_areas.villages.'.$data['village']);
            abort_unless(is_array($area), 422);
            $current->fill(['address' => $data['address'], 'delivery_landmark' => $data['delivery_landmark'] ?? null,
                'village' => $data['village'], 'district' => $area['district'], 'regency' => $area['regency'],
                'province' => config('service_areas.province')])->save();
        });
    }

    public function changePassword(User $actor, string $currentPassword, string $newPassword, ?string $ipAddress): void
    {
        DB::transaction(function () use ($actor, $currentPassword, $newPassword, $ipAddress): void {
            $current = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($current)->authorize('update', $current);
            if (! Hash::check($currentPassword, $current->password)) {
                throw ValidationException::withMessages(['current_password' => 'Password saat ini tidak sesuai.']);
            }
            $current->password = $newPassword;
            $current->save();
            $current->sessions()->delete();
            $current->passwordResetTokens()->whereNull('used_at')->delete();
            $this->audit->record($current, AuditAction::PasswordChanged, $ipAddress);
        });
    }
}
