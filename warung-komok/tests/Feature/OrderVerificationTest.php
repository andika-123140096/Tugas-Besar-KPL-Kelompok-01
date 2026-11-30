<?php

namespace Tests\Feature;

use App\AuditAction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_buyer_order_isolation_upload_validation_and_owner_restriction(): void
    {
        $buyer = User::factory()->create();
        $otherBuyer = User::factory()->create();
        $owner = User::factory()->owner()->create();
        $order = $this->makeOrder($buyer, OrderStatus::MenungguPembayaran);

        // Owner is denied on both buyer and staff order routes.
        $this->actingAs($owner)->withSession(['_token' => 'test-token']);
        $this->get(route('orders.index'))->assertForbidden();
        $this->get(route('staff.orders.index'))->assertForbidden();
        $this->get(route('staff.orders.show', $order))->assertForbidden();
        $this->post(route('staff.orders.verify', $order), ['_token' => 'test-token'])->assertForbidden();

        // Other buyer cannot view or upload to someone else's order.
        $this->actingAs($otherBuyer)->withSession(['_token' => 'test-token']);
        $this->get(route('orders.index'))->assertOk()->assertDontSee($order->getKey());
        $this->get(route('orders.show', $order))->assertForbidden();
        $this->get(route('orders.qris', $order))->assertForbidden();
        $this->post(route('orders.payment-proof.store', $order), [
            '_token' => 'test-token',
            'payment_proof' => UploadedFile::fake()->create('proof.php', 10, 'application/x-php'),
        ])->assertForbidden();

        // Owner buyer sees order and non-image upload is rejected.
        $this->actingAs($buyer)->withSession(['_token' => 'test-token']);
        $this->get(route('orders.index'))->assertOk()->assertSee($order->getKey());
        $this->get(route('checkout.summary', $order))->assertOk()->assertSee('Unggah bukti pembayaran');
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Unggah bukti pembayaran');

        $this->from(route('orders.show', $order))
            ->post(route('orders.payment-proof.store', $order), [
                '_token' => 'test-token',
                'payment_proof' => UploadedFile::fake()->create('payload.php', 10, 'application/x-php'),
            ])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHasErrors('payment_proof');

        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);

        if (function_exists('imagecreatetruecolor')) {
            $this->post(route('orders.payment-proof.store', $order), [
                '_token' => 'test-token',
                'payment_proof' => UploadedFile::fake()->image('bukti.png', 2049, 10),
            ])->assertRedirect(route('orders.show', $order));

            $order->refresh();
            $this->assertSame(OrderStatus::MenungguVerifikasi, $order->status);
            $this->assertNotNull($order->payment_proof_path);
            Storage::disk('local')->assertExists($order->payment_proof_path);
            $proofDimensions = getimagesizefromstring(Storage::disk('local')->get($order->payment_proof_path));
            $this->assertSame([2049, 10], array_slice($proofDimensions, 0, 2));
            $this->assertDatabaseHas('audit_logs', [
                'action' => AuditAction::OrderProofUploaded->value,
                'target_id' => $order->getKey(),
            ]);

            $this->get(route('orders.payment-proof', $order))
                ->assertOk()
                ->assertHeader('Content-Type', 'image/png')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Cache-Control', 'no-store, private');
        } else {
            // Expired order must also reject upload even without GD.
            Order::query()->whereKey($order->getKey())->update(['expires_at' => now()->subMinute()]);
            $this->from(route('orders.show', $order))
                ->post(route('orders.payment-proof.store', $order), [
                    '_token' => 'test-token',
                    'payment_proof' => UploadedFile::fake()->create('bukti.png', 10, 'image/png'),
                ])
                ->assertRedirect(route('orders.show', $order))
                ->assertSessionHasErrors('payment_proof');
        }
    }

    public function test_staff_can_verify_ship_and_complete_order_with_atomic_audit(): void
    {
        $buyer = User::factory()->create();
        $staff = User::factory()->staf()->create();
        $order = $this->makeOrder($buyer, OrderStatus::MenungguVerifikasi, withProof: true);

        $this->actingAs($staff)->withSession(['_token' => 'test-token']);
        $this->get(route('staff.orders.index', ['status' => OrderStatus::MenungguVerifikasi->value]))
            ->assertOk()
            ->assertSee($order->getKey());
        $this->get(route('staff.orders.show', $order))->assertOk()->assertSee('Verifikasi pembayaran');
        $this->get(route('staff.orders.payment-proof', $order))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');

        // Cannot skip directly to shipped before verification.
        $this->from(route('staff.orders.show', $order))
            ->post(route('staff.orders.ship', $order), ['_token' => 'test-token'])
            ->assertRedirect(route('staff.orders.show', $order))
            ->assertSessionHasErrors('status');

        $this->post(route('staff.orders.verify', $order), ['_token' => 'test-token'])
            ->assertRedirect(route('staff.orders.show', $order));
        $order->refresh();
        $this->assertSame(OrderStatus::Dibayar, $order->status);
        $this->assertSame($staff->id, $order->verified_by);

        $this->post(route('staff.orders.ship', $order), ['_token' => 'test-token'])
            ->assertRedirect(route('staff.orders.show', $order));
        $this->assertSame(OrderStatus::Dikirim, $order->fresh()->status);

        $this->post(route('staff.orders.complete', $order), ['_token' => 'test-token'])
            ->assertRedirect(route('staff.orders.show', $order));
        $order->refresh();
        $this->assertSame(OrderStatus::Selesai, $order->status);
        $this->assertNotNull($order->completed_at);

        // Final status cannot be re-completed.
        $completedAt = $order->completed_at;
        $this->from(route('staff.orders.show', $order))
            ->post(route('staff.orders.complete', $order), ['_token' => 'test-token'])
            ->assertSessionHasErrors('status');
        $this->assertTrue($completedAt->equalTo($order->fresh()->completed_at));

        foreach ([AuditAction::OrderVerified, AuditAction::OrderShipped, AuditAction::OrderCompleted] as $action) {
            $this->assertDatabaseHas('audit_logs', [
                'action' => $action->value,
                'target_id' => $order->getKey(),
                'actor_id' => $staff->id,
            ]);
        }
    }

    public function test_staff_rejection_requires_reason_restores_stock_and_skips_deleted_products(): void
    {
        $buyer = User::factory()->create();
        $staff = User::factory()->staf()->create();
        $product = Product::query()->create([
            'name' => 'Minyak Goreng 1 L',
            'description' => 'Kemasan pouch',
            'price' => 18000,
            'stock' => 3,
        ]);

        $order = $this->makeOrder($buyer, OrderStatus::MenungguVerifikasi, withProof: true, itemProduct: $product);
        OrderItem::query()->forceCreate([
            'order_id' => (string) $order->getKey(),
            'product_id' => null,
            'product_name' => 'Produk Terhapus',
            'unit_price' => 5000,
            'quantity' => 1,
            'subtotal' => 5000,
        ]);

        $this->actingAs($staff)->withSession(['_token' => 'test-token']);

        // Blank reason is rejected.
        $this->from(route('staff.orders.show', $order))
            ->post(route('staff.orders.reject', $order), [
                '_token' => 'test-token',
                'rejection_reason' => '   ',
            ])
            ->assertRedirect(route('staff.orders.show', $order))
            ->assertSessionHasErrors('rejection_reason');

        $this->assertSame(3, $product->fresh()->stock);

        $this->post(route('staff.orders.reject', $order), [
            '_token' => 'test-token',
            'rejection_reason' => 'Nominal transfer kurang <script>alert(1)</script>',
        ])->assertRedirect(route('staff.orders.show', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Ditolak, $order->status);
        $this->assertSame($staff->id, $order->verified_by);
        $this->assertSame('Nominal transfer kurang <script>alert(1)</script>', $order->rejection_reason);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditAction::OrderRejected->value,
            'target_id' => $order->getKey(),
        ]);

        // Buyer sees escaped rejection reason on detail page.
        $this->actingAs($buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Nominal transfer kurang &lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_expired_payment_proof_is_rejected_without_file_or_business_changes(): void
    {
        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, OrderStatus::MenungguPembayaran);
        Order::query()->whereKey($order->getKey())->update(['expires_at' => now()->subSecond()]);

        $this->actingAs($buyer)->withSession(['_token' => 'test-token'])
            ->postJson(route('orders.payment-proof.store', $order), [
                '_token' => 'test-token',
                'payment_proof' => UploadedFile::fake()->create('bukti.png', 10, 'image/png'),
            ])->assertUnprocessable()->assertJsonValidationErrors('payment_proof');

        $order->refresh();
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $this->assertNull($order->payment_proof_path);
        $this->assertSame(['images/'.str_repeat('1', 32).'.png'], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_payment_proof_is_rejected_at_the_exact_deadline_without_state_changes(): void
    {
        $deadline = now()->startOfSecond();
        $this->travelTo($deadline);

        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, OrderStatus::MenungguPembayaran);
        Order::query()->whereKey($order->getKey())->update(['expires_at' => $deadline]);

        $this->actingAs($buyer)->withSession(['_token' => 'test-token'])
            ->postJson(route('orders.payment-proof.store', $order), [
                '_token' => 'test-token',
                'payment_proof' => UploadedFile::fake()->create('bukti.png', 10, 'image/png'),
            ])->assertUnprocessable()->assertJsonValidationErrors('payment_proof');

        $order->refresh();
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $this->assertNull($order->payment_proof_path);
        $this->assertSame(['images/'.str_repeat('1', 32).'.png'], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_sixth_payment_proof_request_is_throttled_without_extra_state_changes(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Payment proof rate-limit test requires GD to create a valid synthetic image.');
        }

        $buyer = User::factory()->create();
        $order = $this->makeOrder($buyer, OrderStatus::MenungguPembayaran);
        $this->actingAs($buyer)->withSession(['_token' => 'test-token']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $response = $this->from(route('orders.show', $order))->post(route('orders.payment-proof.store', $order), [
                '_token' => 'test-token',
                'payment_proof' => UploadedFile::fake()->image('bukti-'.$attempt.'.png', 12, 12),
            ]);
            if ($attempt === 0) {
                $response->assertRedirect(route('orders.show', $order));
            } else {
                $response->assertRedirect(route('orders.show', $order))->assertSessionHasErrors('payment_proof');
            }
        }

        $this->postJson(route('orders.payment-proof.store', $order), ['_token' => 'test-token'])
            ->assertTooManyRequests()->assertHeader('Retry-After');

        $this->assertSame(OrderStatus::MenungguVerifikasi, $order->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    private function makeOrder(
        User $buyer,
        OrderStatus $status,
        bool $withProof = false,
        ?Product $itemProduct = null,
    ): Order {
        $qrisPath = 'images/'.str_repeat('1', 32).'.png';
        Storage::disk('local')->put($qrisPath, 'qris-bytes');

        $proofPath = null;
        if ($withProof) {
            $proofPath = 'images/'.str_repeat('2', 32).'.png';
            Storage::disk('local')->put($proofPath, 'proof-bytes');
        }

        $order = Order::query()->forceCreate([
            'user_id' => $buyer->id,
            'status' => $status,
            'recipient_name' => $buyer->full_name,
            'recipient_phone' => $buyer->phone,
            'shipping_address' => 'Jl. Pulau Damar No. 12',
            'shipping_landmark' => 'Pagar hijau',
            'shipping_village' => 'Way Huwi',
            'shipping_district' => 'Jati Agung',
            'shipping_regency' => 'Lampung Selatan',
            'shipping_province' => 'Lampung',
            'note' => null,
            'shipping_fee' => 5000,
            'total' => 41000,
            'expires_at' => now()->addHour(),
            'payment_proof_path' => $proofPath,
            'qris_image_path' => $qrisPath,
        ]);

        OrderItem::query()->forceCreate([
            'order_id' => (string) $order->getKey(),
            'product_id' => $itemProduct?->getKey(),
            'product_name' => $itemProduct?->name ?? 'Beras 1 kg',
            'unit_price' => 18000,
            'quantity' => 2,
            'subtotal' => 36000,
        ]);

        return $order;
    }
}
