<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AccountAudit;
use App\Services\AccountSettings;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AccountPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withCredentials();
        config(['session.driver' => 'database']);
    }

    private function useCookie(TestResponse $response): void
    {
        app('auth')->forgetGuards();
        app()->forgetInstance('auth.driver');
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        app()->forgetInstance('redirect');
        $this->withUnencryptedCookie(config('session.cookie'), $response->getCookie(config('session.cookie'), false)->getValue());
    }

    private function login(User $actor): TestResponse
    {
        $destination = match ($actor->role) {
            UserRole::Pembeli => 'home',
            UserRole::Staf => 'staff.orders.index',
            UserRole::Owner => 'owner.audit.index',
        };
        $response = $this->post('/login', ['username' => $actor->username, 'password' => 'factory-test-password'])->assertRedirect(route($destination));
        $this->useCookie($response);

        return $response;
    }

    private function passwordData(array $overrides = []): array
    {
        return array_replace(['current_password' => 'factory-test-password', 'password' => 'new-test-password', 'password_confirmation' => 'new-test-password'], $overrides);
    }

    public static function roles(): array
    {
        return [[UserRole::Pembeli], [UserRole::Staf], [UserRole::Owner]];
    }

    #[DataProvider('roles')]
    public function test_password_change_is_own_only_atomic_audited_and_ends_all_sessions(UserRole $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $other = User::factory()->create();
        $login = $this->login($actor);
        $currentId = $login->getCookie(config('session.cookie'))->getValue();
        UserSession::factory()->for($actor)->count(2)->create();
        $foreign = UserSession::factory()->for($other)->create();
        $oldToken = session()->token();
        $this->get('/akun/password')->assertOk()->assertSee('Ganti password dan keluar')->assertDontSee('factory-test-password');
        $this->put('/akun/password', $this->passwordData(['user_id' => $other->id, 'role' => 'owner']))->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertGuest();
        $this->assertNotSame($oldToken, session()->token());
        $actor->refresh();
        $this->assertTrue(Hash::check('new-test-password', $actor->password));
        $this->assertFalse(Hash::check('factory-test-password', $actor->password));
        $this->assertTrue(Hash::check('factory-test-password', $other->fresh()->password));
        $this->assertSame('argon2id', password_get_info($actor->password)['algoName']);
        $this->assertSame($role, $actor->role);
        $this->assertSame(0, UserSession::query()->where('user_id', $actor->id)->count());
        $this->assertDatabaseMissing('sessions', ['id' => $currentId]);
        $this->assertDatabaseHas('sessions', ['id' => $foreign->id]);
        $log = AuditLog::query()->sole();
        $this->assertSame(AuditAction::PasswordChanged, $log->action);
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame($actor->username, $log->actor_username);
        $this->assertNull($log->metadata);
        foreach ([$actor->password, 'factory-test-password', 'new-test-password', $currentId] as $secret) {
            $this->assertStringNotContainsString($secret, $log->toJson());
        }
        $this->useCookie($login);
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->post('/login', ['username' => $actor->username, 'password' => 'new-test-password'])->assertRedirect(route(match ($role) {
            UserRole::Pembeli => 'home',
            UserRole::Staf => 'staff.orders.index',
            UserRole::Owner => 'owner.audit.index',
        }));
    }

    public static function invalidChanges(): array
    {
        return [[['current_password' => '']], [['current_password' => 'incorrect-test-password']], [['current_password' => ['array']]],
            [['password' => str_repeat('x', 9)]], [['password' => str_repeat('x', 129)]], [['password_confirmation' => 'mismatch-password']],
            [['password' => ['array']]]];
    }

    #[DataProvider('invalidChanges')]
    public function test_invalid_password_change_preserves_hash_and_sessions(array $overrides): void
    {
        $actor = User::factory()->create();
        $login = $this->login($actor);
        $hash = $actor->password;
        $otherSession = UserSession::factory()->for($actor)->create();
        $this->putJson('/akun/password', $this->passwordData($overrides))->assertUnprocessable();
        $this->assertSame($hash, $actor->fresh()->password);
        $this->assertDatabaseHas('sessions', ['id' => $otherSession->id]);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->useCookie($login);
        $this->get('/akun/profil')->assertOk();
    }

    public static function boundaries(): array
    {
        return [[10], [128]];
    }

    #[DataProvider('boundaries')]
    public function test_new_password_boundaries_and_whitespace_are_not_truncated(int $length): void
    {
        $actor = User::factory()->create();
        $this->login($actor);
        $password = ' '.str_repeat('x', $length - 2).' ';
        $this->put('/akun/password', $this->passwordData(['password' => $password, 'password_confirmation' => $password]))->assertRedirect(route('login'));
        $actor->refresh();
        $this->assertTrue(Hash::check($password, $actor->password));
        $this->assertFalse(Hash::check(trim($password), $actor->password));
    }

    public function test_current_and_new_passwords_are_not_flashed_or_rendered_on_failure(): void
    {
        $actor = User::factory()->create();
        $this->login($actor);
        $response = $this->from('/akun/password')->put('/akun/password', $this->passwordData(['current_password' => 'private-current-password']))
            ->assertSessionHasErrors('current_password')->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->useCookie($response);
        $this->get('/akun/password')->assertOk()->assertSee('Password saat ini tidak sesuai.')->assertDontSee('private-current-password')->assertDontSee('new-test-password');
    }

    public function test_audit_failure_rolls_back_password_and_sessions(): void
    {
        $actor = User::factory()->create();
        $login = $this->login($actor);
        $hash = $actor->password;
        $own = UserSession::factory()->for($actor)->create();
        $this->mock(AccountAudit::class, function (MockInterface $mock): void {
            $mock->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->put('/akun/password', $this->passwordData())->assertServerError();
        $this->assertSame($hash, $actor->fresh()->password);
        $this->assertDatabaseHas('sessions', ['id' => $own->id]);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->useCookie($login);
        $this->get('/akun/profil')->assertOk();
    }

    public function test_password_is_rechecked_against_the_locked_database_record(): void
    {
        $actor = User::factory()->create();
        $newHash = Hash::make('concurrent-test-password');
        User::query()->whereKey($actor->id)->update(['password' => $newHash]);
        try {
            app(AccountSettings::class)->changePassword($actor, 'factory-test-password', 'new-test-password', '127.0.0.1');
            $this->fail('Stale password must not be accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('current_password', $exception->errors());
        }
        $this->assertSame($newHash, $actor->fresh()->password);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_old_in_flight_payload_cannot_restore_access_after_password_change(): void
    {
        $actor = User::factory()->create();
        $login = $this->login($actor);
        $id = $login->getCookie(config('session.cookie'))->getValue();
        $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', 120);
        $payload = $handler->read($id);
        $row = (array) DB::table('sessions')->where('id', $id)->first();
        $this->put('/akun/password', $this->passwordData())->assertRedirect(route('login'));
        $handler->write($id, $payload);
        $this->assertDatabaseMissing('sessions', ['id' => $id]);
        $this->useCookie($login);
        $this->get('/akun/profil')->assertRedirect(route('login'));
        DB::table('sessions')->where('id', $id)->delete();
        DB::table('sessions')->insert($row);
        $this->useCookie($login);
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
