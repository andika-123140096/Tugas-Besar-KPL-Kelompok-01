<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\AuditAction;
use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AccountAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CustomerBlockingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_block_sets_reason_ends_sessions_cancels_links_and_audits_only_allowed_metadata(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $other = User::factory()->create();
        $session = UserSession::factory()->for($target)->create();
        $foreign = UserSession::factory()->for($other)->create();
        $token = PasswordResetToken::factory()->for($target)->create();
        $used = PasswordResetToken::factory()->for($target)->create(['used_at' => now()]);
        $hash = $target->password;
        $this->actingAs($actor)->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => '  Penyalahgunaan akun  ', 'role' => 'owner', 'user_id' => $other->id,
            'password' => 'injected-password', 'session_version' => 999])->assertRedirect(route('staff.customers.show', $target));
        $target->refresh();
        $this->assertTrue($target->isLocked());
        $this->assertSame(AccountLockReason::Blocked, $target->lock_reason);
        $this->assertSame('Penyalahgunaan akun', $target->blocked_reason);
        $this->assertSame(1, $target->session_version);
        $this->assertSame($hash, $target->password);
        $this->assertFalse($other->fresh()->isLocked());
        $this->assertDatabaseMissing('sessions', ['id' => $session->id]);
        $this->assertDatabaseHas('sessions', ['id' => $foreign->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['id' => $token->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $used->id]);
        $log = AuditLog::query()->sole();
        $this->assertSame(AuditAction::CustomerBlocked, $log->action);
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame((string) $target->id, $log->target_id);
        $this->assertSame(['reason' => 'Penyalahgunaan akun'], $log->metadata);
        $this->assertStringNotContainsString('injected-password', $log->toJson());
        $this->assertStringNotContainsString($hash, $log->toJson());
    }

    public function test_unblock_immediately_activates_existing_password_without_reviving_links(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $hash = $target->password;
        $this->actingAs($actor)->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => 'Alasan uji'])->assertRedirect();
        $token = PasswordResetToken::factory()->for($target)->create();
        $this->post('/staf/pembeli/'.$target->id.'/buka-blokir', ['lock_reason' => 'reset'])->assertRedirect(route('staff.customers.show', $target));
        $target->refresh();
        $this->assertFalse($target->isLocked());
        $this->assertNull($target->lock_reason);
        $this->assertNull($target->blocked_reason);
        $this->assertSame(2, $target->session_version);
        $this->assertSame($hash, $target->password);
        $this->assertTrue(Hash::check('factory-test-password', $target->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['id' => $token->id]);
        $this->assertSame(AuditAction::CustomerUnblocked, AuditLog::query()->latest('id')->first()->action);
        $this->assertSame(['reason' => 'Alasan uji'], AuditLog::query()->oldest('id')->first()->metadata);
    }

    public static function invalidReasons(): array
    {
        return [[''], ['  '], [str_repeat('x', 256)], [['array']]];
    }

    #[DataProvider('invalidReasons')]
    public function test_invalid_reason_never_changes_account_or_sessions(mixed $reason): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $session = UserSession::factory()->for($target)->create();
        $this->actingAs($actor)->postJson('/staf/pembeli/'.$target->id.'/blokir', ['reason' => $reason])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertFalse($target->fresh()->isLocked());
        $this->assertSame(0, $target->session_version);
        $this->assertDatabaseHas('sessions', ['id' => $session->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public static function reasonBoundaries(): array
    {
        return [[1], [255]];
    }

    #[DataProvider('reasonBoundaries')]
    public function test_reason_length_boundaries_are_accepted(int $length): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $reason = str_repeat('x', $length);
        $this->actingAs($actor)->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => $reason])->assertRedirect();
        $this->assertSame($reason, $target->fresh()->blocked_reason);
    }

    public function test_repeating_actions_or_unblocking_reset_state_never_bypasses_the_workflow(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $this->actingAs($actor);
        $this->postJson('/staf/pembeli/'.$target->id.'/buka-blokir')->assertUnprocessable();
        $target->locked_at = now();
        $target->lock_reason = AccountLockReason::Reset;
        $target->save();
        $this->postJson('/staf/pembeli/'.$target->id.'/buka-blokir')->assertUnprocessable();
        $this->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => 'Alasan awal'])->assertRedirect();
        $this->postJson('/staf/pembeli/'.$target->id.'/blokir', ['reason' => 'Alasan kedua'])->assertUnprocessable();
        $this->assertSame('Alasan awal', $target->fresh()->blocked_reason);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_audit_failure_restores_reason_state_session_version_sessions_and_tokens(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $session = UserSession::factory()->for($target)->create();
        $token = PasswordResetToken::factory()->for($target)->create();
        $this->mock(AccountAudit::class, function (MockInterface $mock): void {
            $mock->shouldReceive('recordForTarget')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->actingAs($actor)->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => 'Alasan uji'])->assertServerError();
        $target->refresh();
        $this->assertFalse($target->isLocked());
        $this->assertNull($target->blocked_reason);
        $this->assertSame(0, $target->session_version);
        $this->assertDatabaseHas('sessions', ['id' => $session->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $token->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_audit_failure_during_unblock_keeps_the_account_blocked(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->locked()->create(['blocked_reason' => 'Alasan awal', 'session_version' => 1]);
        $this->mock(AccountAudit::class, function (MockInterface $mock): void {
            $mock->shouldReceive('recordForTarget')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->actingAs($actor)->post('/staf/pembeli/'.$target->id.'/buka-blokir')->assertServerError();
        $target->refresh();
        $this->assertTrue($target->isLocked());
        $this->assertSame('Alasan awal', $target->blocked_reason);
        $this->assertSame(1, $target->session_version);
    }
}
