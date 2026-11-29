<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\AuditAction;
use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AccountAudit;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function token(User $target, array $overrides = []): string
    {
        $token = bin2hex(random_bytes(32));
        PasswordResetToken::factory()->for($target)->create(array_replace(['token_hash' => hash('sha256', $token)], $overrides));

        return $token;
    }

    private function passwords(string $password = 'new-recovery-password'): array
    {
        return ['password' => $password, 'password_confirmation' => $password];
    }

    public static function roles(): array
    {
        return [[UserRole::Pembeli], [UserRole::Staf]];
    }

    #[DataProvider('roles')]
    public function test_link_sets_password_activates_target_and_requires_login(UserRole $role): void
    {
        $target = User::factory()->locked(AccountLockReason::Reset)->create(['role' => $role]);
        $other = User::factory()->create();
        $token = $this->token($target);
        $oldHash = $target->password;
        $session = UserSession::factory()->for($target)->create();
        $foreign = UserSession::factory()->for($other)->create();
        $this->get('/reset/'.$token)->assertOk()->assertSee('Atur password baru')->assertDontSee($target->password);
        $this->assertNull($target->passwordResetTokens()->sole()->used_at);
        $this->assertSame($oldHash, $target->fresh()->password);
        $this->assertDatabaseHas('sessions', ['id' => $session->id]);
        $this->post('/reset/'.$token, $this->passwords() + ['user_id' => $other->id, 'role' => 'owner'])
            ->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();
        $target->refresh();
        $this->assertTrue(Hash::check('new-recovery-password', $target->password));
        $this->assertFalse(Hash::check('factory-test-password', $target->password));
        $this->assertSame('argon2id', password_get_info($target->password)['algoName']);
        $this->assertFalse($target->isLocked());
        $this->assertNull($target->lock_reason);
        $this->assertSame($role, $target->role);
        $this->assertNotNull($target->passwordResetTokens()->sole()->used_at);
        $this->assertDatabaseMissing('sessions', ['id' => $session->id]);
        $this->assertDatabaseHas('sessions', ['id' => $foreign->id]);
        $this->assertTrue(Hash::check('factory-test-password', $other->fresh()->password));
        $audit = AuditLog::query()->sole();
        $this->assertSame(AuditAction::PasswordReset, $audit->action);
        $this->assertNull($audit->actor_id);
        $this->assertSame('pengunjung', $audit->actor_role);
        $this->assertSame((string) $target->id, $audit->target_id);
        $this->assertNull($audit->metadata);
        foreach ([$token, $target->password, 'new-recovery-password'] as $secret) {
            $this->assertStringNotContainsString($secret, $audit->toJson());
        }
        $this->postJson('/reset/'.$token, $this->passwords())->assertUnprocessable()->assertJsonValidationErrors('link');
        $this->assertDatabaseCount('audit_logs', 1);
        $destination = $role === UserRole::Staf ? 'staff.orders.index' : 'home';
        $this->post('/login', ['username' => $target->username, 'password' => 'new-recovery-password'])
            ->assertRedirect(route($destination));
    }

    public static function invalidLinks(): array
    {
        return [['used'], ['expired'], ['at_expiry'], ['blocked'], ['owner'], ['unknown'], ['superseded'], ['deleted_user'], ['unknown_lock']];
    }

    #[DataProvider('invalidLinks')]
    public function test_invalid_links_are_uniform_and_do_not_modify_accounts(string $state): void
    {
        $target = User::factory()->create();
        $token = $this->token($target);
        $record = $target->passwordResetTokens()->sole();
        if ($state === 'used') {
            $record->used_at = now();
            $record->save();
        }
        if ($state === 'expired' || $state === 'at_expiry') {
            $record->expires_at = $state === 'expired' ? now()->subSecond() : now();
            $record->save();
        }
        if ($state === 'blocked') {
            $target->locked_at = now();
            $target->lock_reason = AccountLockReason::Blocked;
            $target->save();
        }
        if ($state === 'owner') {
            $target->role = UserRole::Owner;
            $target->save();
        }
        if ($state === 'unknown_lock') {
            $target->locked_at = now();
            $target->save();
        }
        if ($state === 'unknown') {
            $token = str_repeat('f', 64);
        }
        if ($state === 'superseded') {
            $this->token($target);
        }
        if ($state === 'deleted_user') {
            $target->delete();
        }
        $this->get('/reset/'.$token)->assertStatus(410)->assertSee('Link tidak berlaku')->assertDontSee($token);
        $this->postJson('/reset/'.$token, $this->passwords())->assertUnprocessable()->assertJsonPath('errors.link.0', 'Link tidak berlaku. Minta link baru kepada petugas.');
        if ($state !== 'deleted_user') {
            $this->assertTrue(Hash::check('factory-test-password', $target->fresh()->password));
        }
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertGuest();
    }

    public static function invalidPasswords(): array
    {
        return [[['password' => str_repeat('x', 9)]], [['password' => str_repeat('x', 129)]], [['password' => ['array']]],
            [['password_confirmation' => 'mismatch-password']], [['password' => '']]];
    }

    #[DataProvider('invalidPasswords')]
    public function test_invalid_passwords_preserve_unused_token_and_hash(array $overrides): void
    {
        $target = User::factory()->locked(AccountLockReason::Reset)->create();
        $token = $this->token($target);
        $hash = $target->password;
        $this->postJson('/reset/'.$token, array_replace($this->passwords(), $overrides))->assertUnprocessable();
        $this->assertSame($hash, $target->fresh()->password);
        $this->assertTrue($target->isLocked());
        $this->assertNull($target->passwordResetTokens()->sole()->used_at);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public static function boundaries(): array
    {
        return [[10], [128]];
    }

    #[DataProvider('boundaries')]
    public function test_password_boundaries_preserve_whitespace_without_truncation(int $length): void
    {
        $target = User::factory()->create();
        $token = $this->token($target);
        $password = ' '.str_repeat('x', $length - 2).' ';
        $this->post('/reset/'.$token, $this->passwords($password))->assertRedirect(route('login'));
        $target->refresh();
        $this->assertTrue(Hash::check($password, $target->password));
        $this->assertFalse(Hash::check(trim($password), $target->password));
    }

    public function test_audit_failure_rolls_back_consumption_password_and_sessions(): void
    {
        $target = User::factory()->locked(AccountLockReason::Reset)->create();
        $token = $this->token($target);
        $hash = $target->password;
        $session = UserSession::factory()->for($target)->create();
        $this->mock(AccountAudit::class, function (MockInterface $mock): void {
            $mock->shouldReceive('recordForTarget')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->post('/reset/'.$token, $this->passwords())->assertStatus(503)->assertDontSee($token)->assertDontSee('Audit unavailable');
        $this->assertSame($hash, $target->fresh()->password);
        $this->assertTrue($target->isLocked());
        $this->assertNull($target->passwordResetTokens()->sole()->used_at);
        $this->assertDatabaseHas('sessions', ['id' => $session->id]);
    }

    public function test_reset_does_not_replace_an_unrelated_authenticated_identity(): void
    {
        $actor = User::factory()->owner()->create();
        $target = User::factory()->create();
        $token = $this->token($target);
        $this->actingAs($actor)->post('/reset/'.$token, $this->passwords())->assertRedirect(route('account.profile.edit'));
        $this->assertAuthenticatedAs($actor);
        $this->assertTrue(Hash::check('factory-test-password', $actor->fresh()->password));
    }
}
