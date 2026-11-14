<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function roles(): array
    {
        return [[UserRole::Pembeli], [UserRole::Staf], [UserRole::Owner]];
    }

    #[DataProvider('roles')]
    public function test_each_role_can_update_only_its_own_name_and_phone(UserRole $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $other = User::factory()->create();
        $otherBefore = $other->refresh()->getAttributes();
        $before = $actor->refresh()->getAttributes();
        $this->actingAs($actor)->get('/akun/profil')->assertOk()->assertSee('Simpan profil');
        $this->patch('/akun/profil', ['full_name' => '  Nama baru  ', 'phone' => '+628123456789', 'user_id' => $other->id,
            'username' => 'injected', 'role' => 'owner', 'locked_at' => now(), 'password' => 'injected-password',
            'address' => 'injected address', 'village' => 'Way Huwi'])
            ->assertRedirect(route('account.profile.edit'))->assertSessionHas('status');
        $actor->refresh();
        $this->assertSame('Nama baru', $actor->full_name);
        $this->assertSame('+628123456789', $actor->phone);
        foreach (['username', 'role', 'locked_at', 'password', 'address', 'village'] as $field) {
            $this->assertSame($before[$field] ?? null, $actor->getRawOriginal($field));
        }
        $this->assertSame($otherBefore, $other->fresh()->getAttributes());
        $this->get('/akun/profil')->assertSee('Nama baru')->assertDontSee($other->username);
    }

    public static function invalidProfile(): array
    {
        return [[['full_name' => '  ']], [['full_name' => str_repeat('a', 101)]], [['full_name' => ['array']]],
            [['phone' => '']], [['phone' => '08 123']], [['phone' => str_repeat('1', 21)]], [['phone' => ['array']]]];
    }

    #[DataProvider('invalidProfile')]
    public function test_invalid_profile_does_not_modify_the_account(array $overrides): void
    {
        $actor = User::factory()->create();
        $before = $actor->refresh()->getAttributes();
        $this->actingAs($actor)->patchJson('/akun/profil', array_replace(['full_name' => 'Nama', 'phone' => '0812345678'], $overrides))->assertUnprocessable();
        $this->assertSame($before, $actor->fresh()->getAttributes());
    }

    public function test_markup_is_escaped_and_invalid_old_arrays_do_not_break_the_form(): void
    {
        $actor = User::factory()->create();
        $payload = '<script>alert(1)</script>';
        $this->actingAs($actor)->patch('/akun/profil', ['full_name' => $payload, 'phone' => '0812345678'])->assertRedirect();
        $this->get('/akun/profil')->assertOk()->assertSee($payload)->assertDontSee($payload, false);
    }

    public function test_invalid_old_arrays_do_not_break_the_form(): void
    {
        $this->actingAs(User::factory()->create());
        $invalid = $this->from('/akun/profil')->patch('/akun/profil', ['full_name' => ['array'], 'phone' => ['array']])->assertSessionHasErrors(['full_name', 'phone']);
        $response = $this->withCookie(config('session.cookie'), $invalid->getCookie(config('session.cookie'))->getValue())->get('/akun/profil')->assertOk();
        $response->assertSee('Nama lengkap harus berupa teks.');
    }

    public function test_all_settings_pages_and_mutations_require_authentication(): void
    {
        foreach (['/akun/profil', '/akun/alamat', '/akun/password', '/akun/sesi'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
        $this->patch('/akun/profil', [])->assertRedirect(route('login'));
        $this->patch('/akun/alamat', [])->assertRedirect(route('login'));
        $this->delete('/akun/sesi/lainnya', [])->assertRedirect(route('login'));
    }
}
