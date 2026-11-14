<?php

namespace Tests\Feature;

use App\Models\User;
use App\UserRole;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\ViewException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_public_shell_has_brand_service_areas_and_separate_navigation(): void
    {
        $this->get('/')->assertOk()->assertSee('lang="id"', false)
            ->assertSee('Warung Komok')->assertSee('Kebutuhan harian,')
            ->assertDontSee('Keranjang')->assertDontSee('Pesanan saya')->assertSee('Produk belum tersedia')
            ->assertSee('Way Huwi')->assertSee('Perumnas Way Kandis')
            ->assertSee('Pematang Wangi')->assertSee('Way Kandis')
            ->assertSee('Langsung ke konten')->assertDontSee('Laravel')
            ->assertSee('data-navigation-drawer', false)->assertSee('aria-controls="mobile-navigation"', false)
            ->assertSee('aria-expanded="false"', false)->assertSee('Navigasi tanpa JavaScript');
    }

    public function test_query_parameters_do_not_select_an_admin_layout(): void
    {
        $this->get('/?role=owner')->assertOk()->assertDontSee('Audit log')->assertDontSee('Pengaturan warung');
        $this->get('/owner/staf')->assertRedirect(route('login'));
        $this->get('/staf/pembeli')->assertRedirect(route('login'));
    }

    public function test_breadcrumbs_escape_labels_link_parents_and_keep_the_current_page_as_text(): void
    {
        $items = [
            ['label' => 'Staf', 'url' => route('owner.staff.index')],
            ['label' => '<script>name</script>', 'url' => '/unused-current-page'],
        ];

        $this->blade('<x-breadcrumbs :items="$items" />', compact('items'))
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('href="'.route('owner.staff.index').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('&lt;script&gt;name&lt;/script&gt;', false)
            ->assertDontSee('<script>name</script>', false)
            ->assertDontSee('/unused-current-page');
    }

    public function test_account_layout_uses_the_page_title_and_explicit_breadcrumbs_without_the_request_url(): void
    {
        $this->actingAs(User::factory()->make());
        $this->app['request']->server->set('REQUEST_URI', '/reset/private-test-token?token=private-test-token');

        $this->blade('<x-layouts.account title="Profil" description="Informasi akun">Isi profil</x-layouts.account>')
            ->assertSee('<title>Profil', false)->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('Pengaturan akun')->assertSee('Profil')->assertSee('Isi profil')
            ->assertDontSee('private-test-token');
    }

    public function test_guest_layout_does_not_repopulate_passwords(): void
    {
        $this->blade('<x-layouts.guest title="Masuk" description="Masuk ke akunmu."><x-field name="password" label="Password"><x-input name="password" type="password" value="secret-test-value" autocomplete="current-password" /></x-field><x-button type="submit">Masuk</x-button></x-layouts.guest>')
            ->assertSee('Masuk ke akunmu.')->assertSee('autocomplete="current-password"', false)
            ->assertDontSee('secret-test-value')->assertSee('type="submit"', false);
    }

    public static function workspaceRoles(): array
    {
        return [
            [UserRole::Staf, 'Pelanggan', 'Pengaturan warung'],
            [UserRole::Owner, 'Pengaturan warung', 'Pelanggan'],
        ];
    }

    #[DataProvider('workspaceRoles')]
    public function test_workspace_navigation_follows_the_authenticated_role(UserRole $role, string $allowed, string $excluded): void
    {
        $user = User::factory()->make(['role' => $role, 'full_name' => '<script>name</script>']);
        $this->actingAs($user);
        $this->blade('<x-layouts.workspace title="Pengaturan akun"><x-page-header title="Profil" description="Perbarui nama dan nomor telepon." /></x-layouts.workspace>')
            ->assertSee($allowed)->assertDontSee($excluded)->assertSee('Profil')
            ->assertSee('&lt;script&gt;name&lt;/script&gt;', false)->assertDontSee('<script>name</script>', false)
            ->assertDontSee('Segera tersedia')->assertDontSee('Statistik')
            ->assertSee('data-sidebar-toggle', false)->assertSee('aria-controls="workspace-sidebar"', false)
            ->assertSee('data-navigation-drawer', false)->assertSee('aria-label="Breadcrumb"', false);
    }

    public static function deniedWorkspaceUsers(): array
    {
        return [[null, false], [UserRole::Pembeli, false], [UserRole::Staf, true]];
    }

    #[DataProvider('deniedWorkspaceUsers')]
    public function test_private_layout_refuses_guests_buyers_and_locked_accounts(?UserRole $role, bool $locked): void
    {
        if ($role !== null) {
            $user = User::factory()->make(['role' => $role, 'locked_at' => $locked ? now() : null]);
            $this->actingAs($user);
        }
        try {
            $this->blade('<x-layouts.workspace title="Privat">Isi privat</x-layouts.workspace>');
            $this->fail('Private layout must refuse access.');
        } catch (ViewException|HttpException $exception) {
            $cause = $exception;
            while ($cause->getPrevious() !== null) {
                $cause = $cause->getPrevious();
            }
            $this->assertInstanceOf(HttpException::class, $cause);
            $this->assertSame(403, $cause->getStatusCode());
        }
    }

    public function test_validation_messages_and_field_values_are_escaped(): void
    {
        $this->blade('<x-field name="full_name" :label="$payload" :error="$payload"><x-input name="full_name" :value="$payload" :invalid="true" aria-describedby="full_name-error" /></x-field>', ['payload' => '<script>alert(1)</script>'])
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('role="alert"', false)->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="full_name-error"', false);
    }

    public function test_dialog_has_native_cancel_and_an_accessible_title(): void
    {
        $this->blade('<x-dialog id="confirm" title="Hapus staf?">Riwayat tetap tersimpan.<x-slot:actions><x-button variant="danger" type="submit">Hapus staf</x-button></x-slot:actions></x-dialog>')
            ->assertSee('aria-labelledby="confirm-title"', false)
            ->assertSee('id="confirm-title"', false)->assertSee('method="dialog"', false)
            ->assertSee('Batal')->assertSee('Hapus staf');
    }

    public function test_table_has_a_caption_and_semantic_column_headers(): void
    {
        $this->blade('<x-table caption="Daftar staf"><x-slot:head><th scope="col" class="px-5 py-4">Nama</th></x-slot:head><tr><td>Staf uji</td></tr></x-table>')
            ->assertSee('Daftar staf')->assertSee('scope="col"', false)->assertSee('Staf uji');
    }

    public function test_pagination_links_preserve_the_current_filter(): void
    {
        $paginator = new LengthAwarePaginator([], 50, 20, 2, ['path' => '/akun-uji', 'query' => ['search' => 'uji']]);
        $this->blade('<x-pagination :paginator="$paginator" />', compact('paginator'))
            ->assertSee('Halaman 2 dari 3')->assertSee('search=uji', false)
            ->assertSee('rel="prev"', false)->assertSee('rel="next"', false);
    }
}
