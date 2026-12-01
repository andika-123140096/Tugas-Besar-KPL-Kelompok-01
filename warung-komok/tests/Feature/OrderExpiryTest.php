<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\OrderStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class OrderExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_expiry_command_is_scheduled_every_minute(): void
    {
        $this->assertSame(0, Artisan::call('schedule:list'));
        $output = Artisan::output();
        $this->assertStringContainsString('orders:expire', $output);
        $this->assertStringContainsString('password-reset-tokens:prune', $output);
        $this->assertStringContainsString('* * * * *', $output);
    }

    public function test_expired_unpaid_orders_are_cancelled_and_stock_is_restored_once(): void
    {
        $now = CarbonImmutable::now()->startOfSecond();
        $this->travelTo($now);

        $buyer = User::factory()->create();
        $product = Product::query()->create([
            'name' => 'Beras 1 kg',
            'description' => 'Beras putih',
            'price' => 18000,
            'stock' => 1,
        ]);

        $expiredOrder = $this->makeOrder($buyer, OrderStatus::MenungguPembayaran, $now, $product);
        $futureOrder = $this->makeOrder($buyer, OrderStatus::MenungguPembayaran, $now->addMinute());
        $otherStatusOrder = $this->makeOrder($buyer, OrderStatus::MenungguVerifikasi, $now->subMinute());

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame(OrderStatus::Dibatalkan, $expiredOrder->fresh()->status);
        $this->assertSame(OrderStatus::MenungguPembayaran, $futureOrder->fresh()->status);
        $this->assertSame(OrderStatus::MenungguVerifikasi, $otherStatusOrder->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => null,
            'actor_username' => 'sistem',
            'actor_role' => 'sistem',
            'action' => AuditAction::OrderExpired->value,
            'target_id' => $expiredOrder->getKey(),
        ]);

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    private function makeOrder(
        User $buyer,
        OrderStatus $status,
        CarbonInterface $expiresAt,
        ?Product $product = null,
    ): Order {
        $order = Order::query()->forceCreate([
            'user_id' => $buyer->id,
            'status' => $status,
            'recipient_name' => $buyer->full_name,
            'recipient_phone' => $buyer->phone,
            'shipping_address' => 'Jl. Pulau Damar No. 12',
            'shipping_landmark' => null,
            'shipping_village' => 'Way Huwi',
            'shipping_district' => 'Jati Agung',
            'shipping_regency' => 'Lampung Selatan',
            'shipping_province' => 'Lampung',
            'note' => null,
            'shipping_fee' => 5000,
            'total' => 41000,
            'expires_at' => $expiresAt,
            'payment_proof_path' => null,
            'qris_image_path' => 'images/qris.png',
        ]);

        if ($product !== null) {
            OrderItem::query()->forceCreate([
                'order_id' => (string) $order->getKey(),
                'product_id' => (string) $product->getKey(),
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'quantity' => 2,
                'subtotal' => $product->price * 2,
            ]);
        }

        return $order;
    }
}
