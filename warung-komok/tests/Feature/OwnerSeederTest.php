<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\StoreSetting;
use App\Models\User;
use App\UserRole;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OwnerSeeder;
use Database\Seeders\StoreSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class OwnerSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['owner.full_name' => 'Pemilik uji', 'owner.username' => 'owner.uji',
            'owner.phone' => '08123456789', 'owner.password' => 'password-owner-uji']);
    }

    public static function validPasswordLengths(): array
    {
        return [[10], [128]];
    }

    #[DataProvider('validPasswordLengths')]
    public function test_initial_owner_is_hashed_and_audited_without_secrets(int $length): void
    {
        $password = str_repeat('x', $length);
        config(['owner.password' => $password]);
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->sole();
        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertFalse($owner->isLocked());
        $this->assertSame('argon2id', password_get_info($owner->password)['algoName']);
        $this->assertTrue(Hash::check($password, $owner->password));
        $audit = AuditLog::query()->sole();
        $this->assertSame(AuditAction::OwnerSeeded, $audit->action);
        $this->assertNull($audit->actor_id);
        $this->assertSame('sistem', $audit->actor_username);
        $this->assertSame('sistem', $audit->actor_role);
        $this->assertSame((string) $owner->id, $audit->target_id);
        $this->assertNull($audit->metadata);
        $this->assertNull($audit->ip_address);
        $this->assertStringNotContainsString($owner->password, $audit->toJson());
    }

    public static function invalidCredentials(): array
    {
        return [
            ['full_name', null], ['full_name', '  '], ['username', null], ['phone', null],
            ['phone', '+62 invalid'], ['password', null], ['password', str_repeat('x', 9)],
            ['password', str_repeat('x', 129)],
        ];
    }

    #[DataProvider('invalidCredentials')]
    public function test_invalid_setup_leaves_no_partial_owner_or_secret_output(string $field, ?string $value): void
    {
        config(['owner.'.$field => $value]);
        try {
            $this->seed(OwnerSeeder::class);
            $this->fail('Invalid owner configuration must fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('tidak lengkap atau tidak valid', $exception->getMessage());
            if ($field === 'password' && $value !== null) {
                $this->assertStringNotContainsString($value, $exception->getMessage());
            }
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_repeated_seed_does_not_replace_existing_owner(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->sole();
        $hash = $owner->password;
        config(['owner.username' => 'replacement', 'owner.password' => 'changed-password-uji']);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertSame($hash, $owner->fresh()->password);
        $this->assertSame('owner.uji', $owner->fresh()->username);
    }

    public function test_username_collision_does_not_promote_an_account(): void
    {
        $buyer = User::factory()->create(['username' => 'OWNER.UJI']);
        $hash = $buyer->password;
        try {
            $this->seed(OwnerSeeder::class);
            $this->fail('A username collision must fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('sudah digunakan', $exception->getMessage());
        }
        $this->assertSame(UserRole::Pembeli, $buyer->fresh()->role);
        $this->assertSame($hash, $buyer->fresh()->password);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_audit_failure_rolls_back_owner_creation(): void
    {
        Event::listen('eloquent.creating: '.AuditLog::class, function (): never {
            throw new RuntimeException('Simulasi audit gagal');
        });
        try {
            $this->seed(OwnerSeeder::class);
            $this->fail('Audit failure must fail the seed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulasi audit gagal', $exception->getMessage());
        } finally {
            Event::forget('eloquent.creating: '.AuditLog::class);
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_seeding_settings_preserves_existing_shipping_and_qris(): void
    {
        StoreSetting::query()->whereKey(1)->update(['shipping_fee' => 5000, 'qris_image_path' => 'qris-uji.png']);
        $this->seed(StoreSettingSeeder::class);
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 5000, 'qris_image_path' => 'qris-uji.png']);
    }
}
