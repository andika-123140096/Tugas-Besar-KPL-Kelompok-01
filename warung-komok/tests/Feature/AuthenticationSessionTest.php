<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthenticationSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['session.driver' => 'database', 'session.lifetime' => 120]);
    }

    private function useBrowserCookie(string $cookie): void
    {
        app('auth')->forgetGuards();
        app()->forgetInstance('auth.driver');
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        $this->withUnencryptedCookie(config('session.cookie'), $cookie);
    }

    private function cookie(TestResponse $response): string
    {
        return $response->getCookie(config('session.cookie'), false)->getValue();
    }

    private function sessionId(TestResponse $response): string
    {
        return $response->getCookie(config('session.cookie'))->getValue();
    }

    private function login(User $actor): TestResponse
    {
        return $this->post('/login', ['username' => $actor->username, 'password' => 'factory-test-password', 'remember' => true])
            ->assertRedirect(route(match ($actor->role) {
                UserRole::Pembeli => 'home',
                UserRole::Staf => 'staff.orders.index',
                UserRole::Owner => 'owner.audit.index',
            }));
    }

    public function test_login_rotates_database_session_and_old_cookie_cannot_authenticate(): void
    {
        $actor = User::factory()->create();
        $guest = $this->get('/login')->assertOk();
        $guestId = $this->sessionId($guest);
        $this->useBrowserCookie($this->cookie($guest));
        $loggedIn = $this->login($actor);
        $authId = $this->sessionId($loggedIn);
        $this->assertNotSame($guestId, $authId);
        $this->assertDatabaseMissing('sessions', ['id' => $guestId]);
        $this->assertDatabaseHas('sessions', ['id' => $authId, 'user_id' => $actor->id]);
        $this->assertNull($actor->fresh()->remember_token);
        $this->useBrowserCookie($this->cookie($loggedIn));
        $this->get('/akun/profil')->assertOk()->assertSee($actor->full_name);
        $this->useBrowserCookie($this->cookie($guest));
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logout_deletes_session_and_prevents_replay_after_an_in_flight_write(): void
    {
        $actor = User::factory()->create();
        $loggedIn = $this->login($actor);
        $authId = $this->sessionId($loggedIn);
        $oldToken = session()->token();
        $inFlight = new DatabaseSessionHandler(DB::connection(), 'sessions', 120);
        $payload = $inFlight->read($authId);
        $this->assertNotEmpty($payload);
        $this->useBrowserCookie($this->cookie($loggedIn));
        $loggedOut = $this->post('/logout')->assertRedirect(route('home'));
        $this->assertNotSame($oldToken, session()->token());
        $this->assertDatabaseMissing('sessions', ['id' => $authId]);
        $inFlight->write($authId, $payload);
        $this->assertDatabaseMissing('sessions', ['id' => $authId]);
        foreach ([$this->cookie($loggedIn), $this->cookie($loggedOut)] as $cookie) {
            $this->useBrowserCookie($cookie);
            $this->get('/akun/profil')->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_session_is_unusable_after_120_minutes_of_inactivity(): void
    {
        $actor = User::factory()->create();
        $loggedIn = $this->login($actor);
        DB::table('sessions')->where('id', $this->sessionId($loggedIn))->update(['last_activity' => now()->subMinutes(121)->timestamp]);
        $this->useBrowserCookie($this->cookie($loggedIn));
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_locked_account_loses_access_on_the_next_request(): void
    {
        $actor = User::factory()->create();
        $loggedIn = $this->login($actor);
        User::query()->whereKey($actor->id)->update(['locked_at' => now(), 'lock_reason' => AccountLockReason::Blocked->value]);
        $this->useBrowserCookie($this->cookie($loggedIn));
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['id' => $this->sessionId($loggedIn)]);
    }

    public function test_deleted_account_session_cannot_authenticate(): void
    {
        $actor = User::factory()->staf()->create();
        $loggedIn = $this->login($actor);
        $actor->delete();
        $this->useBrowserCookie($this->cookie($loggedIn));
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
