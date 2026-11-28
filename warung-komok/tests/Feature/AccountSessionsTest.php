<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AccountAudit;
use App\Services\AccountSessions;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AccountSessionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withCredentials();
        config(['session.driver' => 'database']);
    }

    public static function roles(): array
    {
        return [[UserRole::Pembeli], [UserRole::Staf], [UserRole::Owner]];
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
        $response = $this->post('/login', ['username' => $actor->username, 'password' => 'factory-test-password'])->assertRedirect(route(match ($actor->role) {
            UserRole::Pembeli => 'home',
            UserRole::Staf => 'staff.orders.index',
            UserRole::Owner => 'owner.audit.index',
        }));
        $this->useCookie($response);

        return $response;
    }

    private function handle(User $actor, string $id): string
    {
        return app(AccountSessions::class)->handle($actor, $id);
    }

    #[DataProvider('roles')]
    public function test_only_own_unexpired_sessions_are_listed_without_raw_identifiers(UserRole $role): void
    {
        $this->travelTo(now()->setTime(8, 15));
        $actor = User::factory()->create(['role' => $role]);
        $login = $this->login($actor);
        $currentId = $login->getCookie(config('session.cookie'))->getValue();
        $own = UserSession::factory()->for($actor)->create(['user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Firefox/130.0', 'ip_address' => '198.51.100.10']);
        $other = UserSession::factory()->create(['ip_address' => '203.0.113.99']);
        $expired = UserSession::factory()->for($actor)->create(['ip_address' => '203.0.113.88', 'last_activity' => now()->subMinutes(121)->timestamp]);
        $response = $this->get('/akun/sesi')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Firefox di Windows')->assertSee('198.51.100.10')->assertSee('15:15 WIB')->assertSee('Sesi ini')
            ->assertDontSee('203.0.113.99')->assertDontSee('203.0.113.88')->assertDontSee($currentId)->assertDontSee($own->id)
            ->assertDontSee($other->id)->assertDontSee($expired->id)->assertDontSee('test-session-payload');
        $response->assertSee($this->handle($actor, $own->id));
        $this->assertNotSame($this->handle($actor, $own->id), $this->handle($other->user, $own->id));
    }

    #[DataProvider('roles')]
    public function test_one_session_is_revoked_with_minimal_audit_and_current_session_remains(UserRole $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $this->login($actor);
        $own = UserSession::factory()->for($actor)->create();
        $foreign = UserSession::factory()->create();
        $handle = $this->handle($actor, $own->id);
        $this->delete('/akun/sesi/'.$handle, ['current_password' => 'factory-test-password', 'user_id' => $foreign->user_id])
            ->assertRedirect(route('account.sessions.index'));
        $this->assertDatabaseMissing('sessions', ['id' => $own->id]);
        $this->assertDatabaseHas('sessions', ['id' => $foreign->id]);
        $this->get('/akun/profil')->assertOk();
        $log = AuditLog::query()->sole();
        $this->assertSame(AuditAction::SessionRevoked, $log->action);
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame(['count' => 1], $log->metadata);
        $this->assertStringNotContainsString($own->id, $log->toJson());
        $this->assertStringNotContainsString($handle, $log->toJson());
        $this->assertStringNotContainsString('factory-test-password', $log->toJson());
        $this->delete('/akun/sesi/'.$handle, ['current_password' => 'factory-test-password'])->assertNotFound();
        $this->assertDatabaseCount('audit_logs', 1);
    }

    #[DataProvider('roles')]
    public function test_revoking_all_others_preserves_current_and_foreign_sessions(UserRole $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $this->login($actor);
        UserSession::factory()->for($actor)->count(2)->create();
        $foreign = UserSession::factory()->create();
        $this->delete('/akun/sesi/lainnya', ['current_password' => 'factory-test-password'])->assertRedirect(route('account.sessions.index'));
        $this->assertSame(1, UserSession::query()->where('user_id', $actor->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => $foreign->id]);
        $this->get('/akun/profil')->assertOk();
        $this->assertSame(AuditAction::SessionOthersRevoked, AuditLog::query()->sole()->action);
        $this->assertSame(['count' => 2], AuditLog::query()->sole()->metadata);
        $this->delete('/akun/sesi/lainnya', ['current_password' => 'factory-test-password'])->assertRedirect();
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_foreign_unknown_raw_expired_and_current_targets_are_denied(): void
    {
        $actor = User::factory()->create();
        $login = $this->login($actor);
        $currentId = $login->getCookie(config('session.cookie'))->getValue();
        $foreign = UserSession::factory()->create();
        $expired = UserSession::factory()->for($actor)->create(['last_activity' => now()->subMinutes(121)->timestamp]);
        foreach ([$this->handle($foreign->user, $foreign->id), $this->handle($actor, $expired->id), str_repeat('a', 64), $foreign->id] as $handle) {
            $this->delete('/akun/sesi/'.$handle, ['current_password' => 'factory-test-password'])->assertNotFound();
        }
        $this->delete('/akun/sesi/'.$this->handle($actor, $currentId), ['current_password' => 'factory-test-password'])->assertForbidden();
        $this->assertDatabaseHas('sessions', ['id' => $foreign->id]);
        $this->assertDatabaseHas('sessions', ['id' => $currentId]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_wrong_or_missing_password_never_revokes_sessions_or_flashes_passwords(): void
    {
        $actor = User::factory()->create();
        $this->login($actor);
        $own = UserSession::factory()->for($actor)->create();
        foreach (['', 'incorrect-test-password'] as $password) {
            $this->deleteJson('/akun/sesi/'.$this->handle($actor, $own->id), ['current_password' => $password])->assertUnprocessable()->assertJsonValidationErrors('current_password');
            $this->deleteJson('/akun/sesi/lainnya', ['current_password' => $password])->assertUnprocessable();
        }
        $response = $this->from('/akun/sesi')->delete('/akun/sesi/lainnya', ['current_password' => 'incorrect-test-password'])
            ->assertSessionMissing('_old_input.current_password');
        $this->useCookie($response);
        $this->get('/akun/sesi')->assertOk()->assertSee('Password saat ini tidak sesuai.')->assertDontSee('incorrect-test-password');
        $this->assertDatabaseHas('sessions', ['id' => $own->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_user_agent_markup_is_never_rendered(): void
    {
        $actor = User::factory()->create();
        $this->login($actor);
        $payload = '<script>alert(1)</script>';
        UserSession::factory()->for($actor)->create(['user_agent' => $payload]);
        $this->get('/akun/sesi')->assertOk()->assertSee('Browser tidak dikenal di perangkat tidak dikenal')->assertDontSee($payload, false);
    }

    public function test_audit_failure_rolls_back_the_session_deletion(): void
    {
        $actor = User::factory()->create();
        $this->login($actor);
        $own = UserSession::factory()->for($actor)->create();
        $this->mock(AccountAudit::class, function (MockInterface $mock): void {
            $mock->shouldReceive('record')->once()->andThrow(new RuntimeException('Audit unavailable'));
        });
        $this->delete('/akun/sesi/'.$this->handle($actor, $own->id), ['current_password' => 'factory-test-password'])->assertServerError();
        $this->assertDatabaseHas('sessions', ['id' => $own->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_revoked_cookie_and_in_flight_payload_cannot_restore_access(): void
    {
        $actor = User::factory()->create();
        $first = $this->login($actor);
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        app('auth')->forgetGuards();
        app()->forgetInstance('auth.driver');
        $second = $this->login($actor);
        $secondId = $second->getCookie(config('session.cookie'))->getValue();
        $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', 120);
        $payload = $handler->read($secondId);
        $this->useCookie($first);
        $this->delete('/akun/sesi/'.$this->handle($actor, $secondId), ['current_password' => 'factory-test-password'])->assertRedirect();
        $handler->write($secondId, $payload);
        $this->assertDatabaseMissing('sessions', ['id' => $secondId]);
        $this->useCookie($second);
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->useCookie($first);
        $this->get('/akun/profil')->assertOk();
    }
}
