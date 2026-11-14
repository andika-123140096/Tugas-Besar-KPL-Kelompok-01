<?php

namespace Database\Factories;

use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PasswordResetToken> */
class PasswordResetTokenFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'token_hash' => hash('sha256', Str::uuid()->toString()), 'expires_at' => now()->addHour(), 'used_at' => null, 'created_by' => null];
    }
}
