<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function registration(array $overrides = []): array
    {
        return array_replace(['full_name' => 'Pelanggan uji', 'username' => 'pelanggan.uji',
            'phone' => '+628123456789', 'password' => 'password-register-uji',
            'password_confirmation' => 'password-register-uji'], $overrides);
    }

    public function test_authentication_pages_are_public_and_have_working_form_actions(): void
    {
        $this->get('/login')->assertOk()->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false)->assertSee('autocomplete="current-password"', false);
        $this->get('/register')->assertOk()->assertSee('action="'.route('register.store').'"', false)
            ->assertSee('name="password_confirmation"', false)->assertDontSee('name="role"', false);
    }

    public function test_registration_sets_buyer_role_and_ignores_sensitive_fields(): void
    {
        $this->post('/register', $this->registration(['role' => 'owner', 'locked_at' => now(),
            'lock_reason' => 'blocked', 'address' => 'Injected address', 'id' => 999]))
            ->assertRedirect(route('login'))->assertSessionHas('status');
        $user = User::query()->sole();
        $this->assertSame(UserRole::Pembeli, $user->role);
        $this->assertFalse($user->isLocked());
        $this->assertNull($user->lock_reason);
        $this->assertNull($user->address);
        $this->assertNotSame(999, $user->id);
        $this->assertSame('argon2id', password_get_info($user->password)['algoName']);
        $this->assertTrue(Hash::check('password-register-uji', $user->password));
        $this->assertGuest();
    }

    public static function validPasswordLengths(): array
    {
        return [[10], [128]];
    }

    #[DataProvider('validPasswordLengths')]
    public function test_registration_accepts_password_boundaries_without_truncation(int $length): void
    {
        $password = str_repeat('x', $length);
        $this->post('/register', $this->registration(['password' => $password, 'password_confirmation' => $password]))
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($password, User::query()->sole()->password));
    }

    public static function invalidRegistration(): array
    {
        return [
            [['password' => 'short']], [['password' => str_repeat('x', 129)]],
            [['password_confirmation' => 'does-not-match']], [['username' => 'ab']],
            [['username' => str_repeat('a', 31)]], [['username' => 'has space']],
            [['username' => 'unicodeé']], [['phone' => '0812-not-digits']],
            [['full_name' => str_repeat('a', 101)]], [['phone' => str_repeat('1', 21)]],
        ];
    }

    #[DataProvider('invalidRegistration')]
    public function test_registration_rejects_invalid_fields_without_creating_accounts(array $overrides): void
    {
        $this->postJson('/register', $this->registration($overrides))->assertUnprocessable();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_case_insensitive_duplicate_username_is_rejected(): void
    {
        User::factory()->create(['username' => 'PELANGGAN.UJI']);
        $this->postJson('/register', $this->registration())->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_password_whitespace_is_preserved(): void
    {
        $password = '  password-register-uji  ';
        $this->post('/register', $this->registration(['password' => $password, 'password_confirmation' => $password]))
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($password, User::query()->sole()->password));
        $this->assertFalse(Hash::check(trim($password), User::query()->sole()->password));
    }

    public static function roles(): array
    {
        return [[UserRole::Pembeli], [UserRole::Staf], [UserRole::Owner]];
    }

    #[DataProvider('roles')]
    public function test_all_roles_can_login_and_read_only_their_own_profile(UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role, 'username' => 'akun.uji']);
        $other = User::factory()->create(['full_name' => 'Profil pengguna lain']);
        $this->withSession(['url.intended' => 'https://example.invalid/untrusted']);
        $oldId = session()->getId();
        $destination = match ($role) {
            UserRole::Pembeli => 'home',
            UserRole::Staf => 'staff.orders.index',
            UserRole::Owner => 'owner.audit.index',
        };
        $this->post('/login', ['username' => 'AKUN.UJI', 'password' => 'factory-test-password', 'role' => 'owner', 'remember' => true])
            ->assertRedirect(route($destination))->assertSessionMissing('url.intended');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldId, session()->getId());
        $this->get('/akun/profil?user_id='.$other->id)->assertOk()->assertSee($user->full_name)
            ->assertSee($user->role->label())->assertDontSee('Profil pengguna lain')
            ->assertDontSee($user->password);
    }

    public function test_invalid_credentials_and_locked_accounts_have_identical_errors(): void
    {
        User::factory()->create(['username' => 'active.uji']);
        User::factory()->locked(AccountLockReason::Blocked)->create(['username' => 'blocked.uji']);
        User::factory()->locked(AccountLockReason::Reset)->create(['username' => 'setup.uji']);
        foreach (['unknown.uji', 'active.uji', 'blocked.uji', 'setup.uji'] as $username) {
            $this->postJson('/login', ['username' => $username, 'password' => 'incorrect-password'])
                ->assertUnprocessable()->assertJsonPath('errors.username.0', 'Username atau password tidak sesuai.');
            $this->assertGuest();
        }
        $this->assertDatabaseCount('audit_logs', 4);
        foreach (AuditLog::all() as $log) {
            $this->assertSame(AuditAction::LoginFailed, $log->action);
            $this->assertNull($log->actor_id);
            $this->assertSame(['reason' => 'invalid_credentials'], $log->metadata);
            $this->assertStringNotContainsString('incorrect-password', $log->toJson());
        }
    }

    public static function lockReasons(): array
    {
        return [[AccountLockReason::Blocked], [AccountLockReason::Reset]];
    }

    #[DataProvider('lockReasons')]
    public function test_correct_password_cannot_login_a_locked_account(AccountLockReason $reason): void
    {
        $user = User::factory()->locked($reason)->create();
        $this->postJson('/login', ['username' => $user->username, 'password' => 'factory-test-password'])
            ->assertUnprocessable()->assertJsonPath('errors.username.0', 'Username atau password tidak sesuai.');
        $this->assertGuest();
        $this->assertSame($reason, $user->fresh()->lock_reason);
    }

    public function test_passwords_are_not_flashed_after_validation_failure(): void
    {
        $password = 'private-test-password';
        $this->from('/register')->post('/register', $this->registration(['password' => $password, 'password_confirmation' => 'different-test-password']))
            ->assertRedirect('/register')->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->get('/register')->assertDontSee($password)->assertDontSee('different-test-password');
        $this->from('/login')->post('/login', ['username' => '<b>not-a-user</b>', 'password' => $password])
            ->assertSessionMissing('_old_input.password');
        $this->get('/login')->assertSee('&lt;b&gt;not-a-user&lt;/b&gt;', false)->assertDontSee('<b>not-a-user</b>', false)
            ->assertDontSee($password);
    }

    public function test_authenticated_users_cannot_register_another_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/login')->assertRedirect(route('account.profile.edit'));
        $this->post('/register', $this->registration())->assertRedirect(route('account.profile.edit'));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_logout_is_post_only_and_ends_authentication(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/logout')->assertStatus(405);
        $oldToken = session()->token();
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertNotSame($oldToken, session()->token());
        $this->get('/akun/profil')->assertRedirect(route('login'));
    }
}
