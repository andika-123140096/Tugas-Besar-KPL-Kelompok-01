<?php

namespace Database\Factories;

use App\AccountLockReason;
use App\Models\User;
use App\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(), 'username' => fake()->unique()->userName(),
            'phone' => '081234567890', 'role' => UserRole::Pembeli,
            'password' => static::$password ??= Hash::make('factory-test-password'),
        ];
    }

    public function staf(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Staf]);
    }

    public function owner(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Owner]);
    }

    public function locked(AccountLockReason $reason = AccountLockReason::Blocked): static
    {
        return $this->state(fn (): array => ['locked_at' => now(), 'lock_reason' => $reason]);
    }
}
