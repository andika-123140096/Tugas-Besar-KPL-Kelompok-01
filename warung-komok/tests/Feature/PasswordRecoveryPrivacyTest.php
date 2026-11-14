<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\Http\Middleware\RequireCsrfToken;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Services\PasswordRecovery;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class PasswordRecoveryPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['session.driver' => 'database']);
    }

    private function token(User $target): string
    {
        $token = bin2hex(random_bytes(32));
        PasswordResetToken::factory()->for($target)->create(['token_hash' => hash('sha256', $token)]);

        return $token;
    }

    private function assertPrivateSession(string $token): void
    {
        $this->assertStringNotContainsString($token, serialize(session()->all()));
        foreach (DB::table('sessions')->pluck('payload') as $payload) {
            $this->assertStringNotContainsString($token, base64_decode($payload));
        }
    }

    private function enableCsrf(): void
    {
        $this->app->bind(RequireCsrfToken::class, fn (Application $app): RequireCsrfToken => new class($app, $app->make(Encrypter::class)) extends RequireCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    }

    public function test_token_url_never_enters_database_session_and_pages_have_privacy_headers(): void
    {
        $target = User::factory()->create();
        $token = $this->token($target);
        $response = $this->get('/reset/'.$token)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')->assertHeader('X-Frame-Options', 'DENY');
        $this->assertPrivateSession($token);
        $this->withCookie(config('session.cookie'), $response->getCookie(config('session.cookie'))->getValue())->get('/login')->assertOk();
        $this->assertPrivateSession($token);
    }

    public function test_invalid_password_render_does_not_flash_or_repopulate_password_or_link(): void
    {
        $target = User::factory()->create();
        $token = $this->token($target);
        $this->post('/reset/'.$token, ['password' => 'private-password-test', 'password_confirmation' => 'mismatching-password-test'])
            ->assertUnprocessable()->assertSee('Konfirmasi password tidak sesuai.')->assertDontSee('private-password-test')->assertDontSee('mismatching-password-test')
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->assertPrivateSession($token);
    }

    public function test_failures_do_not_render_or_log_exception_credentials_even_in_debug_mode(): void
    {
        config(['app.debug' => true]);
        $target = User::factory()->create();
        $token = $this->token($target);
        Log::spy();
        $this->mock(PasswordRecovery::class, function (MockInterface $mock) use ($token): void {
            $mock->shouldReceive('consume')->once()->andThrow(new RuntimeException($token.' private-password-test'));
        });
        $this->post('/reset/'.$token, ['password' => 'private-password-test', 'password_confirmation' => 'private-password-test'])
            ->assertStatus(503)->assertDontSee($token)->assertDontSee('private-password-test')->assertDontSee('RuntimeException')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
        Log::shouldHaveReceived('error')->once()->with('Pemulihan akun gagal diproses.', ['exception_type' => RuntimeException::class]);
        $this->assertPrivateSession($token);
    }

    public function test_link_submission_requires_csrf_even_when_same_origin(): void
    {
        $this->enableCsrf();
        $target = User::factory()->locked(AccountLockReason::Reset)->create();
        $token = $this->token($target);
        $this->withSession(['_token' => 'expected-token'])->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post('/reset/'.$token, ['password' => 'new-password-test', 'password_confirmation' => 'new-password-test'])
            ->assertStatus(419)->assertDontSee($token)->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertNull($target->passwordResetTokens()->sole()->used_at);
        $this->assertTrue($target->fresh()->isLocked());
    }

    public function test_admin_issuance_and_staff_creation_require_csrf(): void
    {
        $this->enableCsrf();
        $staff = User::factory()->staf()->create();
        $target = User::factory()->create();
        $this->actingAs($staff)->withSession(['_token' => 'expected-token'])->post('/staf/pembeli/'.$target->id.'/reset', ['identity_confirmed' => true, 'phone_confirmed' => true])->assertStatus(419);
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->post('/owner/staf', ['full_name' => 'Staf', 'username' => 'staf.new', 'phone' => '08123456789',
            'identity_confirmed' => true, 'phone_confirmed' => true, '_token' => 'wrong-token'])->assertStatus(419);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_changing_password_cancels_all_unused_links_but_keeps_other_accounts_and_used_records(): void
    {
        $target = User::factory()->create();
        $other = PasswordResetToken::factory()->create();
        $used = PasswordResetToken::factory()->for($target)->create(['used_at' => now()]);
        $token = $this->token($target);
        $this->assertNotNull(app(PasswordRecovery::class)->usableToken($token));
        $this->actingAs($target)->put('/akun/password', ['current_password' => 'factory-test-password',
            'password' => 'changed-password-test', 'password_confirmation' => 'changed-password-test'])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('password_reset_tokens', ['token_hash' => hash('sha256', $token)]);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $used->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $other->id]);
        $this->get('/reset/'.$token)->assertStatus(410);
    }
}
