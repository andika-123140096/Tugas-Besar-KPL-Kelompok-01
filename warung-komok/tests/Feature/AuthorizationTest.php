<?php

namespace Tests\Feature;

use App\AccountLockReason;
use App\Models\User;
use App\Models\UserSession;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        foreach (['pembeli', 'staf', 'owner', 'unknown'] as $role) {
            Route::middleware(['web', 'auth', 'role:'.$role])->get('/_test/role/'.$role, fn (): string => 'Authorized');
        }
    }

    public static function rolePairs(): array
    {
        $pairs = [];
        foreach (UserRole::cases() as $actor) {
            foreach (UserRole::cases() as $target) {
                $pairs[] = [$actor, $target];
            }
        }

        return $pairs;
    }

    #[DataProvider('rolePairs')]
    public function test_role_middleware_enforces_the_server_role(UserRole $actorRole, UserRole $routeRole): void
    {
        $actor = User::factory()->create(['role' => $actorRole]);
        $response = $this->actingAs($actor)->get('/_test/role/'.$routeRole->value.'?role='.$routeRole->value);
        $response->assertStatus($actorRole === $routeRole ? 200 : 403);
    }

    public function test_guest_and_unknown_role_configuration_are_denied(): void
    {
        $this->get('/_test/role/owner')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->owner()->create())->get('/_test/role/unknown')->assertForbidden();
    }

    #[DataProvider('rolePairs')]
    public function test_object_policies_enforce_role_and_target_boundaries(UserRole $actorRole, UserRole $targetRole): void
    {
        $actor = User::factory()->create(['role' => $actorRole]);
        $target = User::factory()->create(['role' => $targetRole]);
        $gate = Gate::forUser($actor);
        $manages = ($actorRole === UserRole::Staf && $targetRole === UserRole::Pembeli)
            || ($actorRole === UserRole::Owner && $targetRole === UserRole::Staf);
        $this->assertSame($manages, $gate->allows('manage', $target));
        $this->assertSame($manages, $gate->allows('view', $target));
        $this->assertSame($manages, $gate->allows('resetPassword', $target));
        $this->assertFalse($gate->allows('update', $target));
        $this->assertFalse($gate->allows('manageAddress', $target));
        $this->assertSame($actorRole === UserRole::Staf && $targetRole === UserRole::Pembeli, $gate->allows('block', $target));
        $this->assertSame($actorRole === UserRole::Staf && $targetRole === UserRole::Pembeli, $gate->allows('unblock', $target));
        $this->assertSame($actorRole === UserRole::Owner && $targetRole === UserRole::Staf, $gate->allows('delete', $target));
        $this->assertSame($actorRole === UserRole::Owner, $gate->allows('create', User::class));
        $this->assertTrue($gate->allows('view', $actor));
        $this->assertTrue($gate->allows('update', $actor));
        $this->assertSame($actorRole === UserRole::Pembeli, $gate->allows('manageAddress', $actor));
    }

    public function test_blocked_target_cannot_be_reset_and_locked_actor_has_no_permissions(): void
    {
        $staff = User::factory()->staf()->create();
        $buyer = User::factory()->locked()->create();
        $this->assertFalse(Gate::forUser($staff)->allows('resetPassword', $buyer));
        $buyer->lock_reason = AccountLockReason::Reset;
        $buyer->save();
        $this->assertTrue(Gate::forUser($staff)->allows('resetPassword', $buyer));
        $staff->locked_at = now();
        $staff->lock_reason = AccountLockReason::Reset;
        $staff->save();
        foreach (['view', 'update', 'manage', 'resetPassword', 'block', 'unblock', 'delete', 'manageAddress'] as $ability) {
            $this->assertFalse(Gate::forUser($staff)->allows($ability, $buyer));
        }
        $this->assertFalse(Gate::forUser($staff)->allows('viewAny', User::class));
        $this->assertFalse(Gate::forUser($staff)->allows('create', User::class));
    }

    public function test_session_policy_never_allows_foreign_or_current_session_deletion(): void
    {
        $actor = User::factory()->create();
        $own = UserSession::factory()->for($actor)->create();
        $foreign = UserSession::factory()->create();
        $this->actingAs($actor)->get('/akun/profil')->assertOk();
        $current = UserSession::factory()->for($actor)->create(['id' => session()->getId()]);
        $gate = Gate::forUser($actor);
        $this->assertTrue($gate->allows('view', $own));
        $this->assertTrue($gate->allows('delete', $own));
        $this->assertFalse($gate->allows('view', $foreign));
        $this->assertFalse($gate->allows('delete', $foreign));
        $this->assertTrue($gate->allows('view', $current));
        $this->assertFalse($gate->allows('delete', $current));
    }

    public function test_database_lock_invalidates_an_already_authenticated_user(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor)->get('/akun/profil')->assertOk();
        User::query()->whereKey($actor->id)->update(['locked_at' => now(), 'lock_reason' => AccountLockReason::Blocked->value]);
        $this->get('/akun/profil')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_database_role_is_reloaded_before_authorization(): void
    {
        $actor = User::factory()->owner()->create();
        $this->actingAs($actor)->get('/_test/role/owner')->assertOk();
        User::query()->whereKey($actor->id)->update(['role' => UserRole::Pembeli->value]);
        $this->get('/_test/role/owner')->assertForbidden();
        $this->get('/_test/role/pembeli')->assertOk();
    }
}
