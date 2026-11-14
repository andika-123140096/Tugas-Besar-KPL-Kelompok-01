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

class PasswordRecoveryAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function confirmed(): array
    {
        return ['identity_confirmed' => '1', 'phone_confirmed' => '1', 'confirmed_phone' => '081234567890'];
    }

    private function rawToken(string $url): string
    {
        return basename(parse_url($url, PHP_URL_PATH));
    }

    public static function pairs(): array
    {
        $pairs = [];
        foreach (UserRole::cases() as $actor) {
            foreach (UserRole::cases() as $target) {
                $pairs[] = [$actor, $target];
            }
        }

        return $pairs;
    }

    #[DataProvider('pairs')]
    public function test_issuance_obeys_the_role_and_target_matrix(UserRole $actorRole, UserRole $targetRole): void
    {
        $actor = User::factory()->create(['role' => $actorRole]);
        $target = User::factory()->create(['role' => $targetRole]);
        $prefix = $actorRole === UserRole::Owner ? '/owner/staf/' : '/staf/pembeli/';
        $allowed = ($actorRole === UserRole::Staf && $targetRole === UserRole::Pembeli) || ($actorRole === UserRole::Owner && $targetRole === UserRole::Staf);
        $this->actingAs($actor)->get($prefix.$target->id.'/reset')->assertStatus($allowed ? 200 : 403);
        $this->post($prefix.$target->id.'/reset', $this->confirmed())->assertStatus($allowed ? 200 : 403);
        $this->assertDatabaseCount('password_reset_tokens', $allowed ? 1 : 0);
        $this->assertDatabaseCount('audit_logs', $allowed ? 1 : 0);
    }

    public function test_issue_locks_target_ends_sessions_and_displays_only_a_hash_backed_link_once(): void
    {
        config(['app.url' => 'https://warung.example']);
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $foreign = UserSession::factory()->create();
        $own = UserSession::factory()->for($target)->create();
        $response = $this->actingAs($actor)->withHeader('Host', 'untrusted.invalid')->post('/staf/pembeli/'.$target->id.'/reset', $this->confirmed())->assertOk();
        $url = $response->viewData('url');
        $token = $this->rawToken($url);
        $this->assertStringStartsWith('https://warung.example/reset/', $url);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $token);
        $record = $target->passwordResetTokens()->sole();
        $this->assertSame(hash('sha256', $token), $record->token_hash);
        $this->assertNotSame($token, $record->token_hash);
        $this->assertSame($actor->id, $record->created_by);
        $this->assertNull($record->used_at);
        $this->assertEqualsWithDelta(now()->addHour()->timestamp, $record->expires_at->timestamp, 1);
        $target->refresh();
        $this->assertTrue($target->isLocked());
        $this->assertSame(AccountLockReason::Reset, $target->lock_reason);
        $this->assertDatabaseMissing('sessions', ['id' => $own->id]);
        $this->assertDatabaseHas('sessions', ['id' => $foreign->id]);
        $log = AuditLog::query()->sole();
        $this->assertSame(AuditAction::PasswordLinkIssued, $log->action);
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame((string) $target->id, $log->target_id);
        $this->assertStringNotContainsString($token, $log->toJson());
        $this->assertNull($log->metadata);
        $this->get('/staf/pembeli/'.$target->id.'/reset')->assertOk()->assertDontSee($token)->assertDontSee($url);
        $this->assertStringNotContainsString($token, serialize(session()->all()));
    }

    public function test_new_link_replaces_only_the_targets_unused_links(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $foreign = PasswordResetToken::factory()->create();
        $used = PasswordResetToken::factory()->for($target)->create(['used_at' => now()]);
        $this->actingAs($actor);
        $old = $this->post('/staf/pembeli/'.$target->id.'/reset', $this->confirmed())->assertOk()->viewData('url');
        $new = $this->post('/staf/pembeli/'.$target->id.'/reset', $this->confirmed())->assertOk()->viewData('url');
        $this->assertNotSame($old, $new);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $foreign->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $used->id]);
        $this->get('/reset/'.$this->rawToken($old))->assertStatus(410);
        $this->get('/reset/'.$this->rawToken($new))->assertOk();
    }

    public function test_identity_and_phone_confirmation_are_both_required(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $this->actingAs($actor);
        foreach ([[], ['identity_confirmed' => true], ['phone_confirmed' => true, 'confirmed_phone' => '081234567890'], ['identity_confirmed' => false, 'phone_confirmed' => true, 'confirmed_phone' => '081234567890']] as $data) {
            $this->postJson('/staf/pembeli/'.$target->id.'/reset', $data)->assertUnprocessable();
        }
        $this->assertFalse($target->fresh()->isLocked());
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_changed_recipient_number_requires_fresh_confirmation(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $this->actingAs($actor)->get('/staf/pembeli/'.$target->id.'/reset')->assertOk();
        User::query()->whereKey($target->id)->update(['phone' => '081234567899']);
        $this->postJson('/staf/pembeli/'.$target->id.'/reset', $this->confirmed())->assertUnprocessable()->assertJsonValidationErrors('phone_confirmed');
        $this->assertFalse($target->fresh()->isLocked());
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_blocked_accounts_cannot_be_reset_or_unblocked_through_issuance(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->locked()->create();
        $this->actingAs($actor)->get('/staf/pembeli/'.$target->id.'/reset')->assertOk()->assertSee('Akun diblokir')->assertDontSee('name="identity_confirmed"', false);
        $this->post('/staf/pembeli/'.$target->id.'/reset', $this->confirmed() + ['lock_reason' => null, 'locked_at' => null])->assertForbidden();
        $this->assertSame(AccountLockReason::Blocked, $target->fresh()->lock_reason);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_owner_creates_inactive_staff_with_server_role_and_setup_activates_it(): void
    {
        $owner = User::factory()->owner()->create();
        $response = $this->actingAs($owner)->post('/owner/staf', $this->confirmed() + ['full_name' => 'Staf baru', 'username' => 'staf.baru',
            'phone' => '08123456789', 'role' => 'owner', 'password' => 'injected-password', 'locked_at' => null])->assertCreated();
        $staff = User::query()->where('username', 'staf.baru')->sole();
        $this->assertSame(UserRole::Staf, $staff->role);
        $this->assertTrue($staff->isLocked());
        $this->assertSame(AccountLockReason::Reset, $staff->lock_reason);
        $this->assertFalse(Hash::check('injected-password', $staff->password));
        $this->assertSame('argon2id', password_get_info($staff->password)['algoName']);
        $this->assertSame(2, AuditLog::query()->count());
        $this->assertSame(AuditAction::StaffCreated, AuditLog::query()->orderBy('id')->first()->action);
        $token = $this->rawToken($response->viewData('url'));
        $this->post('/reset/'.$token, ['password' => 'staf-new-password', 'password_confirmation' => 'staf-new-password'])->assertRedirect(route('account.profile.edit'));
        $staff->refresh();
        $this->assertFalse($staff->isLocked());
        $this->assertTrue(Hash::check('staf-new-password', $staff->password));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_staff_creation_rejects_missing_confirmation_and_duplicate_username(): void
    {
        $owner = User::factory()->owner()->create();
        $existing = User::factory()->create(['username' => 'staff.collision']);
        $this->actingAs($owner)->postJson('/owner/staf', ['full_name' => 'Staf', 'username' => 'staff.new', 'phone' => '08123456789'])->assertUnprocessable();
        $this->postJson('/owner/staf', $this->confirmed() + ['full_name' => 'Staf', 'username' => 'STAFF.COLLISION', 'phone' => '08123456789'])->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertDatabaseCount('users', 2);
        $this->assertSame(UserRole::Pembeli, $existing->fresh()->role);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_audit_failure_preserves_old_link_status_and_sessions(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $old = PasswordResetToken::factory()->for($target)->create();
        $session = UserSession::factory()->for($target)->create();
        $this->mock(AccountAudit::class, function (MockInterface $mock): void {
            $mock->shouldReceive('recordForTarget')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->actingAs($actor)->post('/staf/pembeli/'.$target->id.'/reset', $this->confirmed())->assertStatus(503);
        $this->assertFalse($target->fresh()->isLocked());
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $old->id]);
        $this->assertDatabaseCount('password_reset_tokens', 1);
        $this->assertDatabaseHas('sessions', ['id' => $session->id]);
    }

    public function test_staff_creation_is_rolled_back_when_audit_fails(): void
    {
        $owner = User::factory()->owner()->create();
        $this->mock(AccountAudit::class, function (MockInterface $mock): void {
            $mock->shouldReceive('recordForTarget')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->actingAs($owner)->post('/owner/staf', $this->confirmed() + ['full_name' => 'Staf', 'username' => 'staff.new', 'phone' => '08123456789'])->assertStatus(503);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_exact_account_search_is_scoped_to_the_area_and_cannot_list_other_roles(): void
    {
        $staff = User::factory()->staf()->create();
        $buyer = User::factory()->create(['username' => 'buyer.uji']);
        $owner = User::factory()->owner()->create();
        $this->actingAs($staff)->get('/staf/pembeli?username=BUYER.UJI')->assertOk()->assertSee($buyer->full_name);
        $this->get('/staf/pembeli?username='.$owner->username)->assertOk()->assertDontSee($owner->full_name)->assertSee('tidak ditemukan');
        $this->get('/owner/staf')->assertForbidden();
        $this->actingAs($owner)->get('/owner/staf?username='.$staff->username)->assertOk()->assertSee($staff->full_name)->assertSee(route('owner.staff.create'));
        $this->get('/owner/staf?username=buyer.uji')->assertOk()->assertDontSee($buyer->full_name);
        $this->get('/staf/pembeli')->assertForbidden();
    }
}
