<?php

namespace Tests\Feature;

use App\Models\PasswordResetToken;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PruneExpiredPasswordResetTokensTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_password_reset_tokens_are_scheduled_every_minute(): void
    {
        $this->assertSame(0, Artisan::call('schedule:list'));
        $output = Artisan::output();

        $this->assertStringContainsString('password-reset-tokens:prune', $output);
        $this->assertStringContainsString('* * * * *', $output);
    }

    public function test_prune_deletes_only_tokens_expired_at_or_before_now(): void
    {
        $now = CarbonImmutable::now()->startOfSecond();
        $this->travelTo($now);
        $user = User::factory()->create();

        $expiredToken = PasswordResetToken::factory()->for($user)->create([
            'expires_at' => $now->subSecond(),
        ]);
        $deadlineToken = PasswordResetToken::factory()->for($user)->create([
            'expires_at' => $now,
        ]);
        $validToken = PasswordResetToken::factory()->for($user)->create([
            'expires_at' => $now->addSecond(),
        ]);

        $this->artisan('password-reset-tokens:prune')->assertSuccessful();

        $this->assertDatabaseMissing('password_reset_tokens', ['id' => $expiredToken->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['id' => $deadlineToken->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $validToken->id]);
    }
}
