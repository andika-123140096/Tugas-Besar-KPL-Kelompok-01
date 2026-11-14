<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AccountAudit;
use App\Services\PasswordRecovery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class StaffDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_deletion_cascades_staff_credentials_and_preserves_audit_and_other_targets_tokens(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staf()->create(['username' => 'staff.delete']);
        $buyer = User::factory()->create();
        $staffSession = UserSession::factory()->for($staff)->create();
        $buyerSession = UserSession::factory()->for($buyer)->create();
        $owned = PasswordResetToken::factory()->for($staff)->create(['created_by' => $owner->id]);
        $rawToken = bin2hex(random_bytes(32));
        $issued = PasswordResetToken::factory()->for($buyer)->create(['created_by' => $staff->id, 'token_hash' => hash('sha256', $rawToken)]);
        app(AccountAudit::class)->recordForTarget($staff, $buyer, AuditAction::PasswordLinkIssued, '127.0.0.1');
        $pastId = AuditLog::query()->sole()->id;
        $this->actingAs($owner)->get('/owner/staf/'.$staff->id.'/hapus')->assertOk()->assertSee($staff->username);
        $this->assertDatabaseHas('users', ['id' => $staff->id]);
        $this->delete('/owner/staf/'.$staff->id, ['confirmation_username' => $staff->username, 'user_id' => $buyer->id])->assertRedirect(route('owner.staff.index'));
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
        $this->assertDatabaseMissing('sessions', ['id' => $staffSession->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['id' => $owned->id]);
        $this->assertDatabaseHas('sessions', ['id' => $buyerSession->id]);
        $issued->refresh();
        $this->assertNull($issued->created_by);
        $this->assertSame(hash('sha256', $rawToken), $issued->token_hash);
        $this->assertNull(AuditLog::findOrFail($pastId)->actor_id);
        $this->assertSame('staff.delete', AuditLog::findOrFail($pastId)->actor_username);
        $deleted = AuditLog::query()->where('action', AuditAction::StaffDeleted)->sole();
        $this->assertSame($owner->id, $deleted->actor_id);
        $this->assertSame((string) $staff->id, $deleted->target_id);
        $this->assertSame('staff.delete', $deleted->target_label);
        $this->assertNull($deleted->metadata);
        $this->assertNotNull(app(PasswordRecovery::class)->usableToken($rawToken));
        app(PasswordRecovery::class)->consume($rawToken, 'buyer-new-password', null);
        $this->assertNotNull($issued->fresh()->used_at);
        $this->assertAuthenticatedAs($owner);
    }

    public function test_delete_requires_the_exact_username_and_ignores_client_target_fields(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staf()->create(['username' => 'Staff.Case']);
        $this->actingAs($owner);
        foreach (['', 'wrong.username', 'staff.case'] as $confirmation) {
            $this->deleteJson('/owner/staf/'.$staff->id, ['confirmation_username' => $confirmation])->assertUnprocessable()->assertJsonValidationErrors('confirmation_username');
            $this->assertDatabaseHas('users', ['id' => $staff->id]);
        }
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_failed_audit_prevents_staff_deletion_and_keeps_dependencies(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staf()->create();
        $session = UserSession::factory()->for($staff)->create();
        $token = PasswordResetToken::factory()->for($staff)->create();
        $this->mock(AccountAudit::class, function (MockInterface $mock): void {
            $mock->shouldReceive('recordForTarget')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->actingAs($owner)->delete('/owner/staf/'.$staff->id, ['confirmation_username' => $staff->username])->assertServerError();
        $this->assertDatabaseHas('users', ['id' => $staff->id]);
        $this->assertDatabaseHas('sessions', ['id' => $session->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $token->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_username_reuse_creates_a_new_identity_without_changing_the_old_audit_snapshot(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staf()->create(['username' => 'staff.reused']);
        $this->actingAs($owner)->delete('/owner/staf/'.$staff->id, ['confirmation_username' => $staff->username])->assertRedirect();
        $replacement = User::factory()->staf()->create(['username' => 'staff.reused']);
        $this->assertNotSame($staff->id, $replacement->id);
        $log = AuditLog::query()->sole();
        $this->assertSame((string) $staff->id, $log->target_id);
        $this->assertSame('staff.reused', $log->target_label);
    }
}
