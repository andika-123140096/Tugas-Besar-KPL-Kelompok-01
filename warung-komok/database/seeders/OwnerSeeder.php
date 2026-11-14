<?php

namespace Database\Seeders;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\StoreSetting;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $created = DB::transaction(function (): bool {
            StoreSetting::query()->lockForUpdate()->findOrFail(1);
            if (User::query()->where('role', UserRole::Owner)->exists()) {
                return false;
            }
            $credentials = [
                'full_name' => trim((string) config('owner.full_name')),
                'username' => trim((string) config('owner.username')),
                'phone' => trim((string) config('owner.phone')),
                'password' => config('owner.password'),
            ];
            $validator = Validator::make($credentials, [
                'full_name' => ['required', 'string', 'max:100'],
                'username' => ['required', 'string', 'max:30'],
                'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9]+$/'],
                'password' => ['required', 'string', 'min:10', 'max:128'],
            ]);
            if ($validator->fails()) {
                throw new RuntimeException('Konfigurasi OWNER_FULL_NAME, OWNER_USERNAME, OWNER_PHONE, atau OWNER_PASSWORD tidak lengkap atau tidak valid.');
            }
            if (User::query()->where('username', $credentials['username'])->exists()) {
                throw new RuntimeException('Username owner sudah digunakan. Akun yang ada tidak diubah.');
            }
            $owner = User::query()->forceCreate([...$credentials, 'role' => UserRole::Owner]);
            AuditLog::query()->forceCreate([
                'actor_id' => null, 'actor_username' => 'sistem', 'actor_role' => 'sistem',
                'action' => AuditAction::OwnerSeeded, 'target_type' => 'user',
                'target_id' => (string) $owner->getKey(), 'target_label' => $owner->username,
                'metadata' => null, 'ip_address' => null, 'created_at' => now(),
            ]);

            return true;
        });
        $this->command?->info($created ? 'Owner awal berhasil disiapkan.' : 'Owner sudah tersedia. Akun yang ada dipertahankan.');
    }
}
