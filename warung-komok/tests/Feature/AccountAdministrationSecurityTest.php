<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\Http\Middleware\RequireCsrfToken;
use App\Models\AuditLog;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountAdministrationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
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

    public function test_old_session_cannot_reappear_after_block_and_immediate_unblock_with_unchanged_password(): void
    {
        config(['session.driver' => 'database']);
        $staff = User::factory()->staf()->create();
        $target = User::factory()->create();
        $login = $this->post('/login', ['username' => $target->username, 'password' => 'factory-test-password'])->assertRedirect();
        $id = $login->getCookie(config('session.cookie'))->getValue();
        $oldRow = (array) DB::table('sessions')->where('id', $id)->first();
        $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', 120);
        $payload = $handler->read($id);
        $this->actingAs($staff)->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => 'Alasan uji'])->assertRedirect();
        $this->post('/staf/pembeli/'.$target->id.'/buka-blokir')->assertRedirect();
        $this->assertTrue(Hash::check('factory-test-password', $target->fresh()->password));
        $handler->write($id, $payload);
        $this->assertDatabaseMissing('sessions', ['id' => $id]);
        DB::table('sessions')->insert($oldRow);
        $this->useCookie($login);
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->assertGuest();
        $fresh = $this->post('/login', ['username' => $target->username, 'password' => 'factory-test-password'])->assertRedirect(route('account.profile.edit'));
        $this->useCookie($fresh);
        $this->get('/akun/profil')->assertOk();
    }

    public function test_old_reset_link_stays_invalid_after_unblock(): void
    {
        $staff = User::factory()->staf()->create();
        $target = User::factory()->create();
        $token = bin2hex(random_bytes(32));
        PasswordResetToken::factory()->for($target)->create(['token_hash' => hash('sha256', $token)]);
        $this->actingAs($staff)->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => 'Alasan uji'])->assertRedirect();
        $this->post('/staf/pembeli/'.$target->id.'/buka-blokir')->assertRedirect();
        $this->get('/reset/'.$token)->assertStatus(410);
    }

    public function test_internal_session_version_and_block_reason_cannot_be_set_through_profile_or_registration(): void
    {
        $target = User::factory()->create();
        $this->actingAs($target)->patch('/akun/profil', ['full_name' => 'Nama', 'phone' => '08123456789', 'session_version' => 999, 'blocked_reason' => 'Injected reason'])->assertRedirect();
        $this->assertSame(0, $target->fresh()->session_version);
        $this->assertNull($target->blocked_reason);
        $this->assertArrayNotHasKey('session_version', $target->toArray());
        $this->assertArrayNotHasKey('blocked_reason', $target->toArray());
    }

    public function test_stored_markup_is_escaped_in_details_and_confirmation_pages(): void
    {
        $staff = User::factory()->staf()->create();
        $payload = '<script>alert(1)</script>';
        $target = User::factory()->create(['full_name' => $payload]);
        $this->actingAs($staff)->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => $payload])->assertRedirect();
        $this->get('/staf/pembeli/'.$target->id)->assertOk()->assertSee($payload)->assertDontSee($payload, false);
        $this->get('/staf/pembeli/'.$target->id.'/buka-blokir')->assertOk()->assertSee($payload)->assertDontSee($payload, false);
        $this->assertSame(['reason' => $payload], AuditLog::query()->sole()->metadata);
    }

    public static function changes(): array
    {
        return [['POST', 'block', null], ['POST', 'block', 'wrong-token'], ['POST', 'unblock', null], ['POST', 'unblock', 'wrong-token'], ['DELETE', 'delete', null], ['DELETE', 'delete', 'wrong-token']];
    }

    #[DataProvider('changes')]
    public function test_state_changes_require_csrf_even_for_same_origin(string $method, string $action, ?string $token): void
    {
        $this->app->bind(RequireCsrfToken::class, fn (Application $app): RequireCsrfToken => new class($app, $app->make(Encrypter::class)) extends RequireCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $actor = $action === 'delete' ? User::factory()->owner()->create() : User::factory()->staf()->create();
        $target = $action === 'delete' ? User::factory()->staf()->create() : User::factory()->create();
        if ($action === 'unblock') {
            $target->locked_at = now();
            $target->lock_reason = AccountLockReason::Blocked;
            $target->save();
        }
        $path = $action === 'delete' ? '/owner/staf/'.$target->id : '/staf/pembeli/'.$target->id.($action === 'block' ? '/blokir' : '/buka-blokir');
        $this->actingAs($actor)->withSession(['_token' => 'expected-token'])->withHeader('Sec-Fetch-Site', 'same-origin')
            ->call($method, $path, ['_token' => $token, 'reason' => 'Alasan uji', 'confirmation_username' => $target->username])->assertStatus(419);
        $this->assertDatabaseHas('users', ['id' => $target->id]);
        $this->assertSame(0, $target->fresh()->session_version);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_guest_routes_redirect_and_confirmation_gets_have_no_business_effect(): void
    {
        $target = User::factory()->create();
        $staff = User::factory()->staf()->create();
        foreach (['/staf/pembeli', '/staf/pembeli/'.$target->id, '/staf/pembeli/'.$target->id.'/blokir', '/owner/staf/'.$staff->id.'/hapus'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
        $this->actingAs($staff)->get('/staf/pembeli/'.$target->id.'/blokir')->assertOk();
        $this->assertFalse($target->fresh()->isLocked());
        $this->assertSame(0, $target->session_version);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
