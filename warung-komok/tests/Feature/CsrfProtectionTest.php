<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireCsrfToken;
use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->app->bind(RequireCsrfToken::class, fn (Application $app): RequireCsrfToken => new class($app, $app->make(Encrypter::class)) extends RequireCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    }

    public static function mutations(): array
    {
        return [['/login', null], ['/login', 'wrong-token'], ['/register', null], ['/register', 'wrong-token'], ['/logout', null], ['/logout', 'wrong-token']];
    }

    #[DataProvider('mutations')]
    public function test_mutations_require_matching_tokens_even_for_same_origin(string $path, ?string $token): void
    {
        if ($path === '/logout') {
            $this->actingAs(User::factory()->create());
        }
        $this->withSession(['_token' => 'expected-test-token'])->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post($path, ['_token' => $token, 'username' => 'akun.uji', 'password' => 'private-test-password'])
            ->assertStatus(419)->assertDontSee('private-test-password');
        $this->assertDatabaseCount('audit_logs', 0);
        if ($path === '/logout') {
            $this->assertAuthenticated();
        } else {
            $this->assertDatabaseCount('users', 0);
        }
    }

    public function test_matching_token_allows_registration(): void
    {
        $this->withSession(['_token' => 'expected-test-token'])->post('/register', [
            '_token' => 'expected-test-token', 'full_name' => 'Pelanggan uji', 'username' => 'akun.uji', 'phone' => '081234567890',
            'password' => 'password-register-uji', 'password_confirmation' => 'password-register-uji',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_matching_header_allows_login_and_new_token_allows_logout(): void
    {
        $actor = User::factory()->create();
        $this->withSession(['_token' => 'expected-test-token'])->withHeader('X-CSRF-TOKEN', 'expected-test-token')
            ->post('/login', ['username' => $actor->username, 'password' => 'factory-test-password'])
            ->assertRedirect(route('account.profile.edit'));
        $this->assertAuthenticatedAs($actor);
        $this->withHeader('X-CSRF-TOKEN', session()->token())->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_https_session_cookie_has_required_attributes(): void
    {
        config(['session.secure' => true]);
        $response = $this->get('https://localhost/login')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame(120, config('session.lifetime'));
    }
}
