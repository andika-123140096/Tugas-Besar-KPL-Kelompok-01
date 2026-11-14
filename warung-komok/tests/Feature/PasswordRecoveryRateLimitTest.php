<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordRecoveryRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10']);
    }

    public function test_sixth_issuance_is_rejected_without_replacing_the_latest_link(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $this->actingAs($actor);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/staf/pembeli/'.$target->id.'/reset', ['identity_confirmed' => true, 'phone_confirmed' => true, 'confirmed_phone' => '081234567890'])->assertOk();
        }
        $latest = $target->passwordResetTokens()->sole()->id;
        $this->postJson('/staf/pembeli/'.$target->id.'/reset', ['identity_confirmed' => true, 'phone_confirmed' => true, 'confirmed_phone' => '081234567890'])->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertSame($latest, $target->passwordResetTokens()->sole()->id);
        $this->assertSame(5, AuditLog::query()->count());
    }

    public function test_issuance_is_per_actor_across_targets_and_counts_invalid_requests(): void
    {
        $actor = User::factory()->staf()->create();
        $otherActor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $otherTarget = User::factory()->create();
        $this->actingAs($actor);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/staf/pembeli/'.$target->id.'/reset', [])->assertUnprocessable();
        }
        $this->postJson('/staf/pembeli/'.$otherTarget->id.'/reset', [])->assertTooManyRequests();
        $this->actingAs($otherActor)->postJson('/staf/pembeli/'.$target->id.'/reset', [])->assertUnprocessable();
        $this->travel(61)->seconds();
        $this->actingAs($actor)->postJson('/staf/pembeli/'.$target->id.'/reset', [])->assertUnprocessable();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_usage_limit_is_per_ip_across_tokens_and_cannot_be_spoofed(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->withHeader('X-Forwarded-For', '203.0.113.'.$i)->postJson('/reset/'.str_repeat((string) $i, 64), [])->assertUnprocessable();
        }
        $this->postJson('/reset/'.str_repeat('f', 64), [])->assertTooManyRequests()->assertHeader('Retry-After')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.11'])->postJson('/reset/'.str_repeat('f', 64), [])->assertUnprocessable();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10']);
        $this->travel(61)->seconds();
        $this->postJson('/reset/'.str_repeat('f', 64), [])->assertUnprocessable();
    }

    public function test_throttled_valid_token_cannot_change_password_or_consume_the_link(): void
    {
        $target = User::factory()->create();
        $token = bin2hex(random_bytes(32));
        $record = PasswordResetToken::factory()->for($target)->create(['token_hash' => hash('sha256', $token)]);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/reset/'.str_repeat('e', 64), [])->assertUnprocessable();
        }
        $hash = $target->password;
        $this->post('/reset/'.$token, ['password' => 'new-test-password', 'password_confirmation' => 'new-test-password'])->assertTooManyRequests()->assertDontSee($token);
        $this->assertNull($record->fresh()->used_at);
        $this->assertSame($hash, $target->fresh()->password);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_staff_creation_and_reissue_share_the_owner_limit(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staf()->create();
        $this->actingAs($owner);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/owner/staf', [])->assertUnprocessable();
        }
        $this->postJson('/owner/staf/'.$staff->id.'/reset', [])->assertTooManyRequests();
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
}
