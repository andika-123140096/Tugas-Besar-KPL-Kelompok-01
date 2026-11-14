<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\AuditAction;
use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\UserSession;
use App\UserRole;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class AccountFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_account_fields_cannot_be_mass_assigned(): void
    {
        $user = new User;
        $user->fill(['full_name' => 'Akun uji', 'username' => 'akun.uji', 'phone' => '08123456789',
            'password' => 'password-uji-aman', 'role' => 'owner', 'locked_at' => now(), 'lock_reason' => 'blocked']);
        $user->save();

        $this->assertSame(UserRole::Pembeli, $user->fresh()->role);
        $this->assertFalse($user->isLocked());
        $this->assertNull($user->lock_reason);
        $this->assertSame('argon2id', password_get_info($user->password)['algoName']);
        $this->assertTrue(Hash::check('password-uji-aman', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
    }

    public function test_username_uniqueness_is_case_insensitive(): void
    {
        User::factory()->create(['username' => 'Komok']);
        $this->expectException(QueryException::class);
        User::factory()->create(['username' => 'komok']);
    }

    public function test_database_rejects_unknown_roles(): void
    {
        $user = User::factory()->create();
        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $user->id)->update(['role' => 'administrator']);
    }

    public function test_database_rejects_unknown_lock_reasons(): void
    {
        $user = User::factory()->create();
        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $user->id)->update(['lock_reason' => 'other']);
    }

    public function test_staff_deletion_preserves_history_and_tokens_for_other_users(): void
    {
        $staff = User::factory()->staf()->locked(AccountLockReason::Reset)->create();
        $buyer = User::factory()->create();
        $session = UserSession::factory()->for($staff)->create();
        $ownToken = PasswordResetToken::factory()->for($staff)->create();
        $buyerToken = PasswordResetToken::factory()->for($buyer)->create(['created_by' => $staff->id]);
        $log = AuditLog::factory()->create(['actor_id' => $staff->id,
            'actor_username' => $staff->username, 'actor_role' => 'staf',
            'action' => AuditAction::PasswordChanged]);

        $staff->delete();

        $this->assertDatabaseMissing('sessions', ['id' => $session->getKey()]);
        $this->assertDatabaseMissing('password_reset_tokens', ['id' => $ownToken->id]);
        $this->assertNull($buyerToken->fresh()->created_by);
        $this->assertNull($log->fresh()->actor_id);
        $this->assertSame($staff->username, $log->fresh()->actor_username);
        $this->assertSame($buyer->id, $buyerToken->fresh()->user_id);
    }

    public function test_session_secrets_and_token_hashes_are_hidden(): void
    {
        $this->assertArrayNotHasKey('token_hash', PasswordResetToken::factory()->create()->toArray());
        $session = UserSession::factory()->create()->toArray();
        $this->assertArrayNotHasKey('id', $session);
        $this->assertArrayNotHasKey('payload', $session);
    }

    public function test_store_settings_start_without_a_payment_destination(): void
    {
        $settings = StoreSetting::query()->sole();
        $this->assertSame(1, $settings->id);
        $this->assertSame(0, $settings->shipping_fee);
        $this->assertNull($settings->qris_image_path);
    }

    public function test_database_rejects_another_store_settings_row(): void
    {
        $this->expectException(QueryException::class);
        DB::table('store_settings')->insert(['id' => 2, 'shipping_fee' => 0, 'updated_at' => now()]);
    }

    public function test_database_rejects_negative_shipping_fees(): void
    {
        $this->expectException(QueryException::class);
        DB::table('store_settings')->where('id', 1)->update(['shipping_fee' => -1]);
    }

    public function test_audit_models_cannot_be_updated(): void
    {
        $log = AuditLog::factory()->create();
        $this->expectException(LogicException::class);
        $log->target_label = 'Diubah';
        $log->save();
    }

    public function test_audit_models_cannot_be_deleted(): void
    {
        $log = AuditLog::factory()->create();
        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_empty_foundation_can_be_rolled_back_and_reapplied(): void
    {
        $path = glob(database_path('migrations/*_prepare_account_foundation.php'))[0];
        $migration = require $path;
        $migration->down();
        $this->assertTrue(Schema::hasColumn('users', 'email'));
        $this->assertFalse(Schema::hasTable('audit_logs'));
        $migration->up();
        $this->assertTrue(Schema::hasColumn('users', 'username'));
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 0]);
    }

    public function test_migration_refuses_to_convert_existing_account_data(): void
    {
        $user = User::factory()->create();
        $path = glob(database_path('migrations/*_prepare_account_foundation.php'))[0];
        $migration = require $path;
        try {
            $migration->up();
            $this->fail('Migration must refuse existing accounts.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('pemetaan data lama', $exception->getMessage());
        }
        $this->assertDatabaseHas('users', ['id' => $user->id, 'username' => $user->username]);
    }
}
