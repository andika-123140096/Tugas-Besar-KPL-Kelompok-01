<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountAddressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function areas(): array
    {
        return [['Way Huwi', 'Jati Agung', 'Lampung Selatan'], ['Perumnas Way Kandis', 'Tanjung Senang', 'Bandar Lampung'],
            ['Pematang Wangi', 'Tanjung Senang', 'Bandar Lampung'], ['Way Kandis', 'Tanjung Senang', 'Bandar Lampung']];
    }

    #[DataProvider('areas')]
    public function test_address_uses_server_mapping_and_ignores_foreign_target(string $village, string $district, string $regency): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($actor)->patch('/akun/alamat', ['village' => $village, 'address' => '  Jl. Melati No. 1  ', 'delivery_landmark' => '   ',
            'district' => 'Injected district', 'regency' => 'Injected regency', 'province' => 'Injected province', 'country' => 'Injected country',
            'user_id' => $other->id, 'role' => 'owner', 'full_name' => 'Injected name'])
            ->assertRedirect(route('account.address.edit'))->assertSessionHas('status');
        $actor->refresh();
        $this->assertSame('Jl. Melati No. 1', $actor->address);
        $this->assertNull($actor->delivery_landmark);
        $this->assertSame($village, $actor->village);
        $this->assertSame($district, $actor->district);
        $this->assertSame($regency, $actor->regency);
        $this->assertSame('Lampung', $actor->province);
        $this->assertSame(UserRole::Pembeli, $actor->role);
        $this->assertNotSame('Injected name', $actor->full_name);
        $this->assertNull($other->fresh()->address);
        $this->get('/akun/alamat')->assertOk()->assertSee($district)->assertSee($regency)->assertSee('Indonesia')
            ->assertSee('Pastikan alamat berada di desa/kelurahan yang dipilih.');
    }

    public static function invalidAddress(): array
    {
        return [[['village' => 'Jatimulyo']], [['village' => 'Tanjung Senang']], [['village' => ['Way Huwi']]],
            [['address' => '  ']], [['address' => str_repeat('x', 256)]], [['address' => ['array']]],
            [['delivery_landmark' => str_repeat('x', 256)]], [['delivery_landmark' => ['array']]]];
    }

    #[DataProvider('invalidAddress')]
    public function test_invalid_address_has_no_effect(array $overrides): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor)->patchJson('/akun/alamat', array_replace(['village' => 'Way Huwi', 'address' => 'Jl. Melati'], $overrides))->assertUnprocessable();
        $this->assertNull($actor->fresh()->address);
        $this->assertNull($actor->village);
    }

    public function test_maximum_text_lengths_are_accepted_and_markup_is_escaped(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor)->patch('/akun/alamat', ['village' => 'Way Huwi', 'address' => str_repeat('x', 255), 'delivery_landmark' => str_repeat('y', 255)])->assertRedirect();
        $actor->refresh();
        $this->assertSame(255, strlen($actor->address));
        $this->assertSame(255, strlen($actor->delivery_landmark));
        $payload = '<img src=x onerror=alert(1)>';
        $this->patch('/akun/alamat', ['village' => 'Way Kandis', 'address' => $payload, 'delivery_landmark' => $payload])->assertRedirect();
        $this->get('/akun/alamat')->assertSee($payload)->assertDontSee($payload, false);
        $this->from('/akun/alamat')->patch('/akun/alamat', ['village' => ['array'], 'address' => ['array'], 'delivery_landmark' => ['array']])->assertSessionHasErrors();
        $this->get('/akun/alamat')->assertOk();
    }

    public function test_staff_and_owner_cannot_access_or_modify_addresses(): void
    {
        foreach ([UserRole::Staf, UserRole::Owner] as $role) {
            $actor = User::factory()->create(['role' => $role]);
            $this->actingAs($actor)->get('/akun/alamat')->assertForbidden();
            $this->patch('/akun/alamat', ['village' => 'Way Huwi', 'address' => 'Jl. Melati'])->assertForbidden();
            $this->assertNull($actor->fresh()->address);
            $this->get('/akun/profil')->assertDontSee('href="'.route('account.address.edit').'"', false);
        }
    }
}
