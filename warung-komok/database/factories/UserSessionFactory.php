<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<UserSession> */
class UserSessionFactory extends Factory
{
    public function definition(): array
    {
        return ['id' => Str::random(40), 'user_id' => User::factory(), 'ip_address' => '127.0.0.1', 'user_agent' => 'Browser uji', 'payload' => 'test-session-payload', 'last_activity' => now()->timestamp];
    }
}
