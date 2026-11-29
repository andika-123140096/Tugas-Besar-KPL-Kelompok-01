<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\OrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerStatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_only_active_owner_can_access_statistics_and_invalid_periods_are_rejected(): void
    {
        $this->get('/owner/statistik')->assertRedirect(route('login'));

        $lockedOwner = User::factory()->owner()->locked()->create();
        $this->actingAs($lockedOwner)->get('/owner/statistik')->assertRedirect(route('login'));

        foreach ([User::factory()->create(), User::factory()->staf()->create()] as $deniedUser) {
            $this->actingAs($deniedUser)->get('/owner/statistik')->assertForbidden();
        }

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        $default = $this->get('/owner/statistik')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Statistik penjualan')
            ->viewData('stats');
        $this->assertSame(7, $default['period']);
        $this->assertCount(7, $default['days']);

        $monthly = $this->get('/owner/statistik?period=30')->assertOk()->viewData('stats');
        $this->assertSame(30, $monthly['period']);
        $this->assertCount(30, $monthly['days']);

        foreach (['period=14', 'period=9999999', 'period=7;DROP+TABLE+orders', 'period[]=7'] as $query) {
            $response = $this->get('/owner/statistik?'.$query)
                ->assertRedirect(route('owner.statistics.index'))
                ->assertSessionHasErrors('period');
            $this->followRedirects($response)->assertOk();
        }

        $this->getJson('/owner/statistik?period=15')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('period')
            ->assertDontSee('total_revenue');
    }

    public function test_statistics_aggregate_wib_days_zero_fill_created_counts_and_completed_product_revenue(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00:00', 'UTC'));

        $buyer = User::factory()->create([
            'full_name' => 'Rahasia Pembeli Uji',
            'phone' => '081299998888',
        ]);
        $owner = User::factory()->owner()->create();

        // Exactly 2026-11-23 00:00:00 WIB -> inside 7-day created_at window, not completed.
        $this->makeOrder($buyer, OrderStatus::MenungguPembayaran, 5000, 40000, '2026-11-22 17:00:00');

        // Created 2026-11-22 23:59:59 WIB -> outside 7-day created_at window,
        // but completed 2026-11-29 00:00:00 WIB -> inside today's revenue (total - shipping_fee = 30000).
        $this->makeOrder($buyer, OrderStatus::Selesai, 5000, 35000, '2026-11-22 16:59:59', '2026-11-28 17:00:00');

        // Created today, rejected -> counts in orders_count, excluded from revenue.
        $this->makeOrder($buyer, OrderStatus::Ditolak, 5000, 55000, '2026-11-29 05:00:00');

        $response = $this->actingAs($owner)
            ->get('/owner/statistik?period=7')
            ->assertOk()
            ->assertDontSee('Rahasia Pembeli Uji')
            ->assertDontSee('081299998888')
            ->assertDontSee('Jl. Rahasia No. 99');

        $stats = $response->viewData('stats');
        $byDate = collect($stats['days'])->keyBy('date');

        $this->assertSame('2026-11-23', $stats['start_date']);
        $this->assertSame('2026-11-29', $stats['end_date']);
        $this->assertSame(2, $stats['total_orders']);
        $this->assertSame(30000, $stats['total_revenue']);

        $this->assertSame(1, $byDate['2026-11-23']['orders_count']);
        $this->assertSame(0, $byDate['2026-11-23']['revenue']);
        $this->assertSame(0, $byDate['2026-11-26']['orders_count']);
        $this->assertSame(0, $byDate['2026-11-26']['revenue']);
        $this->assertSame(1, $byDate['2026-11-29']['orders_count']);
        $this->assertSame(30000, $byDate['2026-11-29']['revenue']);

        $monthly = $this->get('/owner/statistik?period=30')->assertOk()->viewData('stats');
        $this->assertSame(3, $monthly['total_orders']);
        $this->assertSame(30000, $monthly['total_revenue']);
    }

    private function makeOrder(
        User $buyer,
        OrderStatus $status,
        int $shippingFee,
        int $total,
        string $createdAtUtc,
        ?string $completedAtUtc = null,
    ): Order {
        return Order::query()->forceCreate([
            'user_id' => $buyer->id,
            'status' => $status,
            'recipient_name' => $buyer->full_name,
            'recipient_phone' => $buyer->phone,
            'shipping_address' => 'Jl. Rahasia No. 99',
            'shipping_landmark' => null,
            'shipping_village' => 'Way Huwi',
            'shipping_district' => 'Jati Agung',
            'shipping_regency' => 'Lampung Selatan',
            'shipping_province' => 'Lampung',
            'note' => null,
            'shipping_fee' => $shippingFee,
            'total' => $total,
            'expires_at' => CarbonImmutable::parse($createdAtUtc, 'UTC')->addHour(),
            'payment_proof_path' => null,
            'qris_image_path' => 'images/'.str_repeat('1', 32).'.png',
            'completed_at' => $completedAtUtc,
            'created_at' => $createdAtUtc,
            'updated_at' => $createdAtUtc,
        ]);
    }
}
