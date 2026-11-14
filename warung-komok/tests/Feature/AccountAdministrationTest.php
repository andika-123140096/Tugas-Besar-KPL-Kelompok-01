<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function pairs(): array
    {
        $pairs = [];
        foreach (UserRole::cases() as $actor) {
            foreach (UserRole::cases() as $target) {
                $pairs[] = [$actor, $target];
            }
        }

return $pairs;
    }

    #[DataProvider('pairs')]
    public function test_administration_role_and_target_matrix(UserRole $actorRole, UserRole $targetRole): void
    {
        $actor = User::factory()->create(['role' => $actorRole]);
        $target = User::factory()->create(['role' => $targetRole]);
        $this->actingAs($actor);
        $staffAccess = $actorRole === UserRole::Staf && $targetRole === UserRole::Pembeli;
        $ownerAccess = $actorRole === UserRole::Owner && $targetRole === UserRole::Staf;
        $this->get('/staf/pembeli/'.$target->id)->assertStatus($staffAccess ? 200 : 403);
        $this->get('/owner/staf/'.$target->id)->assertStatus($ownerAccess ? 200 : 403);
        $this->post('/staf/pembeli/'.$target->id.'/blokir', ['reason' => 'Alasan uji'])->assertStatus($staffAccess ? 302 : 403);
        $this->post('/staf/pembeli/'.$target->id.'/buka-blokir')->assertStatus($staffAccess ? 302 : 403);
        $this->delete('/owner/staf/'.$target->id, ['confirmation_username' => $target->username])->assertStatus($ownerAccess ? 302 : 403);
        $this->assertSame(! $ownerAccess, User::query()->whereKey($target->id)->exists());
    }

    public function test_list_is_paginated_scoped_and_preserves_filters(): void
    {
        $actor = User::factory()->staf()->create();
        $owner = User::factory()->owner()->create(['full_name' => 'Owner tidak ditampilkan']);
        User::factory()->count(23)->create(['full_name' => 'Pelanggan pencarian']);
        User::factory()->locked()->create(['full_name' => 'Pelanggan diblokir']);
        $response = $this->actingAs($actor)->get('/staf/pembeli?q=Pelanggan&status=active')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertDontSee($owner->full_name);
        $accounts = $response->viewData('accounts');
        $this->assertSame(23, $accounts->total());
        $this->assertCount(20, $accounts);
        $this->assertTrue($accounts->every(fn (User $user): bool => $user->role === UserRole::Pembeli && ! $user->isLocked()));
        $this->assertStringContainsString('q=Pelanggan', $accounts->nextPageUrl());
        $this->assertStringContainsString('status=active', $accounts->nextPageUrl());
        $page2 = $this->get('/staf/pembeli?q=Pelanggan&status=active&page=2')->assertOk()->viewData('accounts');
        $this->assertCount(3, $page2);
        $this->assertSame(2, $page2->currentPage());
        $oversized = $this->get('/staf/pembeli?q=Pelanggan&status=active&page=9223372036854775807')->assertOk()->viewData('accounts');
        $this->assertSame(2, $oversized->currentPage());
        $this->assertCount(3, $oversized);
    }

    public function test_owner_list_includes_only_staff_and_staff_search_matches_names_and_usernames(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staf()->create(['full_name' => 'Nama dicari', 'username' => 'staff.dicari']);
        User::factory()->create(['full_name' => 'Nama dicari', 'username' => 'buyer.dicari']);
        $this->actingAs($owner)->get('/owner/staf?q=Nama')->assertOk()->assertSee($staff->username)->assertDontSee('buyer.dicari');
        $this->get('/owner/staf?q=staff.dicari')->assertOk()->assertSee($staff->full_name);
        $this->get('/owner/staf?q=buyer.dicari')->assertOk()->assertSee('tidak ditemukan');
    }

    public function test_like_wildcards_are_literal_search_characters(): void
    {
        $actor = User::factory()->staf()->create();
        $literal = User::factory()->create(['full_name' => 'Nama 100%_!']);
        $other = User::factory()->create(['full_name' => 'Nama biasa']);
        $this->actingAs($actor)->get('/staf/pembeli?q='.urlencode('%_!'))->assertOk()->assertSee($literal->full_name)->assertDontSee($other->full_name);
    }

    public function test_status_filters_do_not_mix_active_reset_and_blocked(): void
    {
        $actor = User::factory()->staf()->create();
        User::factory()->create(['username' => 'active.uji']);
        User::factory()->locked(AccountLockReason::Reset)->create(['username' => 'reset.uji']);
        User::factory()->locked()->create(['username' => 'blocked.uji']);
        $this->actingAs($actor);
        foreach (['active' => 'active.uji', 'reset' => 'reset.uji', 'blocked' => 'blocked.uji'] as $status => $username) {
            $accounts = $this->get('/staf/pembeli?status='.$status)->assertOk()->viewData('accounts');
            $this->assertCount(1, $accounts);
            $this->assertSame($username, $accounts->first()->username);
        }
    }

    public static function invalidFilters(): array
    {
        return [[['q' => ['array']]], [['q' => str_repeat('x', 101)]], [['status' => 'owner']], [['status' => ['array']]],
            [['page' => 0]], [['page' => -1]], [['page' => 'sql']], [['page' => ['array']]], [['page' => str_repeat('9', 30)]]];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_rejected(array $query): void
    {
        $this->actingAs(User::factory()->staf()->create())->getJson('/staf/pembeli?'.http_build_query($query))->assertUnprocessable();
    }

    public function test_detail_does_not_expose_credentials_or_session_data(): void
    {
        $actor = User::factory()->staf()->create();
        $target = User::factory()->create();
        $this->actingAs($actor)->get('/staf/pembeli/'.$target->id)->assertOk()->assertSee($target->full_name)->assertSee($target->phone)
            ->assertDontSee($target->password)->assertDontSee('session_version')->assertDontSee('token_hash')->assertDontSee('payload');
        $this->get('/staf/pembeli/'.$target->id.'/sesi')->assertNotFound();
    }
}
