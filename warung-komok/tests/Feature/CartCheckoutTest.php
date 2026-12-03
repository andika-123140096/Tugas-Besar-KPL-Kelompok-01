<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\OrderStatus;
use App\Services\Checkout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'checkout-test-token';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        DB::table('store_settings')->where('id', 1)->update([
            'shipping_fee' => 5000,
            'qris_image_path' => 'images/'.str_repeat('c', 32).'.png',
        ]);
        Storage::disk('local')->put('images/'.str_repeat('c', 32).'.png', 'test-qris');
    }

    public static function invalidQuantities(): array
    {
        return [
            [-1],
            [0],
            ['1.5'],
            ['not-a-number'],
            [['quantity' => 2]],
            [1000001],
        ];
    }

    #[DataProvider('invalidQuantities')]
    public function test_cart_rejects_invalid_quantity_shapes_without_changing_stock_or_cart(mixed $quantity): void
    {
        $buyer = $this->buyer();
        $product = $this->product(stock: 4);

        $this->actingAs($buyer)->withSession(['_token' => self::TOKEN])
            ->postJson(route('cart.store'), [
                '_token' => self::TOKEN,
                'product_id' => $product->getKey(),
                'quantity' => $quantity,
            ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(4, $product->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
    }

    #[DataProvider('invalidQuantities')]
    public function test_cart_update_rejects_invalid_quantity_shapes_without_changing_the_item(mixed $quantity): void
    {
        $buyer = $this->buyer();
        $product = $this->product(stock: 4);
        $item = $this->cartItem($buyer, $product, 2);

        $this->actingAs($buyer)->withSession(['_token' => self::TOKEN])
            ->patchJson(route('cart.update', $item), [
                '_token' => self::TOKEN,
                'quantity' => $quantity,
            ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_cart_item_cannot_be_updated_by_another_buyer(): void
    {
        $owner = $this->buyer();
        $other = $this->buyer();
        $product = $this->product(stock: 4);
        $item = $this->cartItem($owner, $product, 2);

        $this->actingAs($other)->withSession(['_token' => self::TOKEN])
            ->patch(route('cart.update', $item), ['_token' => self::TOKEN, 'quantity' => 3])
            ->assertForbidden();

        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_checkout_ignores_forged_totals_owner_and_shipping_and_uses_server_snapshots(): void
    {
        $buyer = $this->buyer(['address' => '  Jl. Melati No. 7  ', 'village' => 'Way Huwi']);
        $other = $this->buyer(['full_name' => 'Pembeli lain']);
        $product = $this->product(price: 12500, stock: 5);
        $item = $this->cartItem($buyer, $product, 2);

        $now = now()->startOfSecond();
        $this->travelTo($now);
        $response = $this->actingAs($buyer)->withSession(['_token' => self::TOKEN])
            ->post(route('checkout.store'), [
                '_token' => self::TOKEN,
                'note' => 'catatan uji',
                'user_id' => $other->id,
                'price' => 1,
                'subtotal' => 1,
                'total' => 1,
                'shipping_fee' => 0,
                'village' => 'Tanjung Senang',
                'district' => 'Palsu',
                'regency' => 'Palsu',
                'province' => 'Palsu',
            ])->assertRedirect();

        $order = Order::query()->sole();
        $line = OrderItem::query()->sole();
        $this->assertSame($buyer->id, $order->user_id);
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $this->assertSame('Jl. Melati No. 7', $order->shipping_address);
        $this->assertSame('Way Huwi', $order->shipping_village);
        $this->assertSame('Jati Agung', $order->shipping_district);
        $this->assertSame('Lampung Selatan', $order->shipping_regency);
        $this->assertSame('Lampung', $order->shipping_province);
        $this->assertSame(5000, $order->shipping_fee);
        $this->assertSame(30000, $order->total);
        $this->assertSame('catatan uji', $order->note);
        $this->assertSame((string) $product->getKey(), $line->product_id);
        $this->assertSame('Produk uji', $line->product_name);
        $this->assertSame(12500, $line->unit_price);
        $this->assertSame(2, $line->quantity);
        $this->assertSame(25000, $line->subtotal);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::OrderCreated)->count());
        $this->assertTrue($order->expires_at->equalTo(now()->addHour()));

        $product->update(['price' => 30000]);
        $buyer->update([
            'address' => 'Alamat yang diubah setelah checkout',
            'village' => 'Way Kandis',
            'district' => 'Tanjung Senang',
            'regency' => 'Bandar Lampung',
        ]);
        $newQrisPath = 'images/'.str_repeat('e', 32).'.png';
        Storage::disk('local')->put($newQrisPath, 'new-qris');
        DB::table('store_settings')->where('id', 1)->update([
            'shipping_fee' => 9000,
            'qris_image_path' => $newQrisPath,
        ]);

        $this->assertSame('Jl. Melati No. 7', $order->fresh()->shipping_address);
        $this->assertSame('Way Huwi', $order->fresh()->shipping_village);
        $this->assertSame(5000, $order->fresh()->shipping_fee);
        $this->assertSame('images/'.str_repeat('c', 32).'.png', $order->fresh()->qris_image_path);
        $this->assertSame(12500, $line->fresh()->unit_price);
    }

    public function test_checkout_preview_rejects_a_stored_shipping_fee_above_the_maximum(): void
    {
        $buyer = $this->buyer();
        DB::table('store_settings')->where('id', 1)->update(['shipping_fee' => 1000001]);

        try {
            app(Checkout::class)->preview($buyer);
            $this->fail('Checkout preview accepted an invalid stored shipping fee.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('checkout', $exception->errors());
        }
    }

    public function test_missing_qris_or_audit_failure_leaves_checkout_state_unchanged(): void
    {
        $buyer = $this->buyer();
        $product = $this->product(stock: 3);
        $item = $this->cartItem($buyer, $product, 2);

        DB::table('store_settings')->where('id', 1)->update(['qris_image_path' => null]);
        $this->actingAs($buyer)->withSession(['_token' => self::TOKEN])
            ->postJson(route('checkout.store'), ['_token' => self::TOKEN])
            ->assertUnprocessable()->assertJsonValidationErrors('checkout');
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        DB::table('store_settings')->where('id', 1)->update([
            'qris_image_path' => 'images/'.str_repeat('c', 32).'.png',
        ]);
        Event::listen('eloquent.creating: '.AuditLog::class, function (): never {
            throw new RuntimeException('Simulasi audit gagal');
        });
        try {
            $this->postJson(route('checkout.store'), ['_token' => self::TOKEN])->assertServerError();
        } finally {
            Event::forget('eloquent.creating: '.AuditLog::class);
        }

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(2, $item->fresh()->quantity);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_sixth_checkout_request_is_throttled_without_a_second_order_or_stock_change(): void
    {
        $buyer = $this->buyer();
        $product = $this->product(stock: 1);
        $this->cartItem($buyer, $product, 1);
        $this->actingAs($buyer)->withSession(['_token' => self::TOKEN]);

        $this->post(route('checkout.store'), ['_token' => self::TOKEN])->assertRedirect();
        for ($attempt = 1; $attempt < 5; $attempt++) {
            $this->post(route('checkout.store'), ['_token' => self::TOKEN])->assertRedirect();
        }
        $this->postJson(route('checkout.store'), ['_token' => self::TOKEN])
            ->assertTooManyRequests()->assertHeader('Retry-After');

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertSame(0, $product->fresh()->stock);
    }

    private function buyer(array $attributes = []): User
    {
        return User::factory()->create(array_replace([
            'address' => 'Jl. Melati No. 1',
            'village' => 'Way Huwi',
            'district' => 'Jati Agung',
            'regency' => 'Lampung Selatan',
            'province' => 'Lampung',
        ], $attributes));
    }

    private function product(int $price = 12500, int $stock = 4): Product
    {
        return Product::query()->create([
            'name' => 'Produk uji',
            'description' => 'Produk untuk pengujian checkout',
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    private function cartItem(User $buyer, Product $product, int $quantity): CartItem
    {
        return CartItem::query()->forceCreate([
            'user_id' => $buyer->id,
            'product_id' => (string) $product->getKey(),
            'quantity' => $quantity,
        ]);
    }
}
