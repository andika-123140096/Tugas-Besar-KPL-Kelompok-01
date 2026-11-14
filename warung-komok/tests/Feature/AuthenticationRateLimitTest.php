<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthenticationRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10']);
    }

    private function failLogin(string $username = 'unknown.uji'): TestResponse
    {
        return $this->postJson('/login', ['username' => $username, 'password' => 'incorrect-password']);
    }

    public function test_sixth_login_is_throttled_and_logged_without_credentials(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failLogin()->assertUnprocessable();
        }
        $response = $this->failLogin()->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertGreaterThan(0, (int) $response->headers->get('Retry-After'));
        $this->assertDatabaseCount('audit_logs', 6);
        $log = AuditLog::query()->latest('id')->firstOrFail();
        $this->assertSame(['reason' => 'rate_limited'], $log->metadata);
        $this->assertSame('198.51.100.10', $log->ip_address);
        $this->assertStringNotContainsString('incorrect-password', $log->toJson());
    }

    public function test_username_case_and_padding_share_the_same_bucket(): void
    {
        User::factory()->create(['username' => 'akun.uji']);
        foreach (['akun.uji', 'AKUN.UJI', ' Akun.Uji ', 'akun.UJI', 'AKUN.uji'] as $username) {
            $this->failLogin($username)->assertUnprocessable();
        }
        $this->postJson('/login', ['username' => 'akun.uji', 'password' => 'factory-test-password'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_different_username_or_ip_has_an_independent_bucket(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failLogin()->assertUnprocessable();
        }
        $this->failLogin('other.uji')->assertUnprocessable();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.11']);
        $this->failLogin()->assertUnprocessable();
    }

    public function test_login_bucket_expires_after_sixty_seconds(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failLogin()->assertUnprocessable();
        }
        $this->failLogin()->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->failLogin()->assertUnprocessable();
    }

    public function test_forwarding_headers_cannot_spoof_the_ip_even_with_a_cloud_like_host(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10', 'HTTP_HOST' => 'fake.on-forge.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->withHeaders(['X-Forwarded-For' => '203.0.113.'.$i, 'X-Real-IP' => '203.0.113.99',
                'Forwarded' => 'for=203.0.113.98'])->failLogin()->assertUnprocessable();
        }
        $this->withHeaders(['X-Forwarded-For' => '203.0.113.123'])->failLogin()->assertTooManyRequests();
        $this->assertSame(['198.51.100.10'], AuditLog::query()->pluck('ip_address')->unique()->values()->all());
    }

    public function test_mysql_collation_aliases_cannot_bypass_the_login_limit(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('MySQL collation verification.');
        }
        User::factory()->create(['username' => 'pelanggan']);
        for ($i = 0; $i < 5; $i++) {
            $this->failLogin('pelanggan')->assertUnprocessable();
        }
        $this->failLogin('pélanggan')->assertTooManyRequests();
    }

    public function test_registration_limit_counts_invalid_requests_without_creating_accounts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/register', [])->assertUnprocessable();
        }
        $this->postJson('/register', [])->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_sixth_valid_registration_has_no_business_effect(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', ['full_name' => 'Pelanggan uji', 'username' => 'pelanggan.'.$i,
                'phone' => '08123456789', 'password' => 'password-register-uji', 'password_confirmation' => 'password-register-uji'])
                ->assertRedirect(route('login'));
        }
        $this->postJson('/register', ['full_name' => 'Pelanggan keenam', 'username' => 'pelanggan.6',
            'phone' => '08123456789', 'password' => 'password-register-uji', 'password_confirmation' => 'password-register-uji'])
            ->assertTooManyRequests();
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseMissing('users', ['username' => 'pelanggan.6']);
    }
}
