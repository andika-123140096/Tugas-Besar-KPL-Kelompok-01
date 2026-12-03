<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Http\Middleware\RequireCsrfToken;
use App\Models\AuditLog;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\StoreSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_owner_sees_empty_settings_and_can_save_shipping_without_qris(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->get('/owner/pengaturan')->assertOk()
            ->assertSee('Belum ada QRIS.')->assertSee('enctype="multipart/form-data"', false)
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/owner/pengaturan/qris')->assertNotFound();
        $this->patch('/owner/pengaturan', ['shipping_fee' => '0', 'id' => 2, 'qris_image_path' => '../secret'])
            ->assertRedirect(route('owner.settings.edit'))->assertSessionHas('status');
        $this->assertDatabaseCount('store_settings', 1);
        $settings = StoreSetting::query()->sole();
        $this->assertSame(1, $settings->id);
        $this->assertSame(0, $settings->shipping_fee);
        $this->assertNull($settings->qris_image_path);
        $this->assertSame(AuditAction::SettingsUpdated, AuditLog::query()->sole()->action);
    }

    public function test_owner_saves_maximum_fee_with_qris_and_minimal_actor_audit(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->patch('/owner/pengaturan', ['shipping_fee' => '1000000',
            'qris_image' => UploadedFile::fake()->image('private-original-name.png', 300, 300),
            'actor_id' => 999, 'metadata' => ['injected' => true], 'action' => 'owner.seeded'])
            ->assertRedirect(route('owner.settings.edit'))->assertSessionHasNoErrors();
        $settings = StoreSetting::query()->sole();
        $this->assertSame(1000000, $settings->shipping_fee);
        Storage::disk('local')->assertExists($settings->qris_image_path);
        $audit = AuditLog::query()->sole();
        $this->assertSame($owner->id, $audit->actor_id);
        $this->assertSame($owner->username, $audit->actor_username);
        $this->assertSame('owner', $audit->actor_role);
        $this->assertSame(AuditAction::SettingsUpdated, $audit->action);
        $this->assertSame('store_settings', $audit->target_type);
        $this->assertSame('1', $audit->target_id);
        $this->assertEquals(['previous_shipping_fee' => 0, 'shipping_fee' => 1000000, 'qris_changed' => true], $audit->metadata);
        $this->assertStringNotContainsString('private-original-name', json_encode($audit->toArray()));
        $this->get('/owner/pengaturan')->assertOk()->assertSee(route('owner.settings.qris'))->assertDontSee($settings->qris_image_path);
        $this->get('/owner/pengaturan/qris?path=../secret.txt')->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Cache-Control', 'no-store, private')
            ->assertContent(Storage::disk('local')->get($settings->qris_image_path));
        $this->get('/storage/'.$settings->qris_image_path)->assertNotFound();
        Storage::disk('public')->assertMissing($settings->qris_image_path);
    }

    public function test_replacement_keeps_previous_file_and_omitting_upload_keeps_current_file(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->patch('/owner/pengaturan', ['shipping_fee' => 1000, 'qris_image' => UploadedFile::fake()->image('first.png')])->assertRedirect();
        $first = StoreSetting::query()->findOrFail(1)->qris_image_path;
        $bytes = Storage::disk('local')->get($first);
        $snapshot = DB::transaction(fn (): array => app(StoreSettings::class)->snapshotForCheckout());
        $this->patch('/owner/pengaturan', ['shipping_fee' => 2000, 'qris_image' => UploadedFile::fake()->image('second.jpg')])->assertRedirect();
        $second = StoreSetting::query()->findOrFail(1)->qris_image_path;
        $this->assertNotSame($first, $second);
        $this->assertSame($bytes, Storage::disk('local')->get($first));
        $this->assertSame(['shipping_fee' => 1000, 'qris_image_path' => $first], $snapshot);
        $this->patch('/owner/pengaturan', ['shipping_fee' => 3000])->assertRedirect();
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 3000, 'qris_image_path' => $second]);
        $this->assertSame(2, count(Storage::disk('local')->allFiles()));
        $this->assertSame(false, AuditLog::query()->orderByDesc('id')->first()->metadata['qris_changed']);
        $this->get('/owner/pengaturan/qris')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_service_rejects_shipping_fee_above_maximum_before_uploading_or_auditing(): void
    {
        $owner = User::factory()->owner()->create();

        try {
            app(StoreSettings::class)->update($owner, 1000001, UploadedFile::fake()->image('qris.png'), null);
            $this->fail('A shipping fee above the configured maximum was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('shipping_fee', $exception->errors());
            $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 0, 'qris_image_path' => null]);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public static function invalidFees(): array
    {
        return [[null], [''], [-1], ['0.5'], ['1.0'], ['1e3'], ['Rp1.000.001'], ['1000001'], ['1000000000000'], ['999999999999999999999999999999'], ['abc'], [[]]];
    }

    #[DataProvider('invalidFees')]
    public function test_invalid_fee_rejects_entire_change_without_storing_upload(mixed $fee): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->from('/owner/pengaturan')->patch('/owner/pengaturan', [
            'shipping_fee' => $fee, 'qris_image' => UploadedFile::fake()->image('qris.png'),
        ])->assertRedirect('/owner/pengaturan')->assertSessionHasErrors('shipping_fee');
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 0, 'qris_image_path' => null]);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_invalid_image_rejects_fee_change_and_keeps_existing_qris(): void
    {
        $owner = User::factory()->owner()->create();
        app(StoreSettings::class)->update($owner, 1000, UploadedFile::fake()->image('old.png'), null);
        $path = StoreSetting::query()->findOrFail(1)->qris_image_path;
        $this->actingAs($owner)->from('/owner/pengaturan')->patch('/owner/pengaturan', [
            'shipping_fee' => 9000, 'qris_image' => UploadedFile::fake()->createWithContent('fake.png', '<?php echo "unsafe"; ?>'),
        ])->assertRedirect('/owner/pengaturan')->assertSessionHasErrors('qris_image');
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 1000, 'qris_image_path' => $path]);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertSame([$path], Storage::disk('local')->allFiles());
    }

    public function test_database_audit_failure_rolls_back_settings_and_removes_only_new_file(): void
    {
        $owner = User::factory()->owner()->create();
        app(StoreSettings::class)->update($owner, 1000, UploadedFile::fake()->image('old.png'), null);
        $path = StoreSetting::query()->findOrFail(1)->qris_image_path;
        AuditLog::creating(function (AuditLog $audit): void {
            $audit->actor_id = PHP_INT_MAX;
        });
        try {
            app(StoreSettings::class)->update($owner, 5000, UploadedFile::fake()->image('new.png'), null);
            $this->fail('An invalid audit foreign key was accepted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 1000, 'qris_image_path' => $path]);
            $this->assertDatabaseCount('audit_logs', 1);
            $this->assertSame([$path], Storage::disk('local')->allFiles());
        }
    }

    public static function unauthorizedActors(): array
    {
        return [['guest'], ['pembeli'], ['staf'], ['locked-owner']];
    }

    #[DataProvider('unauthorizedActors')]
    public function test_other_actors_cannot_read_change_or_preview_settings(string $role): void
    {
        if ($role !== 'guest') {
            $factory = User::factory();
            $actor = match ($role) {
                'staf' => $factory->staf()->create(),
                'locked-owner' => $factory->owner()->locked()->create(),
                default => $factory->create(),
            };
            $this->actingAs($actor);
        }
        foreach ([['GET', '/owner/pengaturan'], ['PATCH', '/owner/pengaturan'], ['GET', '/owner/pengaturan/qris']] as [$method, $path]) {
            $response = $this->call($method, $path, ['shipping_fee' => 9000], files: ['qris_image' => UploadedFile::fake()->image('qris.png')]);
            if (in_array($role, ['guest', 'locked-owner'])) {
                $response->assertRedirect(route('login'));
            } else {
                $response->assertForbidden();
            }
        }
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 0, 'qris_image_path' => null]);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public static function csrfTokens(): array
    {
        return [[null], ['incorrect']];
    }

    #[DataProvider('csrfTokens')]
    public function test_csrf_is_required_even_for_same_origin_multipart_submission(?string $token): void
    {
        $this->app->bind(RequireCsrfToken::class, fn (Application $app): RequireCsrfToken => new class($app, $app->make(Encrypter::class)) extends RequireCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $this->actingAs(User::factory()->owner()->create())->withSession(['_token' => 'expected-token'])->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post('/owner/pengaturan', ['_method' => 'PATCH', '_token' => $token, 'shipping_fee' => 9000, 'qris_image' => UploadedFile::fake()->image('qris.png')])->assertStatus(419);
        $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 0, 'qris_image_path' => null]);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_stale_owner_object_cannot_bypass_fresh_authorization(): void
    {
        $actor = User::factory()->owner()->create();
        DB::table('users')->where('id', $actor->id)->update(['role' => 'staf']);
        try {
            app(StoreSettings::class)->update($actor, 9000, UploadedFile::fake()->image('qris.png'), null);
            $this->fail('A stale owner role was accepted.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 0]);
            $this->assertSame([], Storage::disk('local')->allFiles());
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_snapshot_rejects_a_stored_shipping_fee_above_the_configured_maximum(): void
    {
        DB::table('store_settings')->where('id', 1)->update(['shipping_fee' => 1000001]);

        try {
            DB::transaction(fn (): array => app(StoreSettings::class)->snapshotForCheckout());
            $this->fail('An invalid stored shipping fee was accepted for checkout.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('checkout', $exception->errors());
        }
    }

    public function test_missing_or_unsafe_file_reference_is_not_served_or_used_in_snapshot(): void
    {
        $owner = User::factory()->owner()->create();
        foreach ([null, 'images/'.str_repeat('a', 32).'.png', '../secret.txt'] as $path) {
            DB::table('store_settings')->where('id', 1)->update(['qris_image_path' => $path]);
            $this->actingAs($owner)->get('/owner/pengaturan/qris')->assertNotFound();
            try {
                DB::transaction(fn (): array => app(StoreSettings::class)->snapshotForCheckout());
                $this->fail('An unavailable QRIS was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('checkout', $exception->errors());
            }
        }
    }

    public function test_http_upload_obeys_exact_size_and_dimension_limits(): void
    {
        $owner = User::factory()->owner()->create();
        $source = UploadedFile::fake()->image('valid.png', 20, 20)->get();
        $boundary = str_pad($source, 2097152, ' ');
        $this->actingAs($owner)->patch('/owner/pengaturan', ['shipping_fee' => 5000,
            'qris_image' => UploadedFile::fake()->createWithContent('qris.png', $boundary)])->assertRedirect()->assertSessionHasNoErrors();
        $path = StoreSetting::query()->findOrFail(1)->qris_image_path;
        foreach ([UploadedFile::fake()->createWithContent('qris.png', $boundary.' '), UploadedFile::fake()->image('wide.png', 2049, 10)] as $file) {
            $this->from('/owner/pengaturan')->patch('/owner/pengaturan', ['shipping_fee' => 9000, 'qris_image' => $file])
                ->assertRedirect('/owner/pengaturan')->assertSessionHasErrors('qris_image');
            $this->assertDatabaseHas('store_settings', ['id' => 1, 'shipping_fee' => 5000, 'qris_image_path' => $path]);
            $this->assertDatabaseCount('audit_logs', 1);
            $this->assertSame([$path], Storage::disk('local')->allFiles());
        }
    }
}
