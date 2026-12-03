<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Checkout
{
    public function __construct(
        private StoreSettings $storeSettings,
        private ImageUpload $images,
    ) {}

    /**
     * @return array{
     *     items: Collection<int, CartItem>,
     *     subtotal: int,
     *     shipping_fee: int,
     *     total: int,
     *     has_qris: bool,
     *     shipping: ?array{
     *         recipient_name: string,
     *         recipient_phone: string,
     *         address: string,
     *         landmark: ?string,
     *         village: string,
     *         district: string,
     *         regency: string,
     *         province: string
     *     }
     * }
     */
    public function preview(User $actor): array
    {
        Gate::forUser($actor)->authorize('create', Order::class);

        $items = CartItem::query()
            ->where('user_id', $actor->id)
            ->with('product')
            ->orderBy('id')
            ->get();

        $subtotal = $items->sum(fn (CartItem $item): int => ($item->product?->price ?? 0) * $item->quantity);
        $settings = StoreSetting::query()->findOrFail(1);
        if ($settings->shipping_fee < 0 || $settings->shipping_fee > StoreSetting::MAX_SHIPPING_FEE) {
            throw ValidationException::withMessages(['checkout' => 'Pengaturan ongkir tidak valid. Hubungi owner sebelum melanjutkan pesanan.']);
        }
        $shipping = $this->resolveShippingSnapshot($actor);

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping_fee' => $settings->shipping_fee,
            'total' => $subtotal + $settings->shipping_fee,
            'has_qris' => $this->images->exists($settings->qris_image_path),
            'shipping' => $shipping,
        ];
    }

    public function placeOrder(User $actor, ?string $note, ?string $ipAddress): Order
    {
        Gate::forUser($actor)->authorize('create', Order::class);

        $trimmedNote = $note !== null ? trim($note) : null;
        $cleanNote = $trimmedNote === '' ? null : $trimmedNote;

        return DB::transaction(function () use ($actor, $cleanNote, $ipAddress): Order {
            $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($currentActor)->authorize('create', Order::class);

            $shipping = $this->resolveShippingSnapshot($currentActor);

            if ($shipping === null) {
                throw ValidationException::withMessages([
                    'address' => 'Lengkapi profil dan alamat pengiriman dalam wilayah layanan sebelum checkout.',
                ]);
            }

            $storeSnapshot = $this->storeSettings->snapshotForCheckout();

            $cartItems = CartItem::query()
                ->where('user_id', $currentActor->id)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'checkout' => 'Keranjang masih kosong.',
                ]);
            }

            $productIds = $cartItems->pluck('product_id')->unique()->sort()->values()->all();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $orderLines = [];
            $itemsSubtotal = 0;

            foreach ($cartItems as $cartItem) {
                $product = $products->get($cartItem->product_id);

                if ($product === null) {
                    throw ValidationException::withMessages([
                        'checkout' => 'Ada produk di keranjang yang sudah dihapus. Periksa kembali keranjang kamu.',
                    ]);
                }

                if ($product->stock < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'checkout' => $product->stock < 1
                            ? "Stok {$product->name} sudah habis."
                            : "Stok {$product->name} tidak mencukupi (tersisa {$product->stock}).",
                    ]);
                }

                $affected = Product::query()
                    ->whereKey($product->getKey())
                    ->where('stock', '>=', $cartItem->quantity)
                    ->decrement('stock', $cartItem->quantity);

                if ($affected !== 1) {
                    throw ValidationException::withMessages([
                        'checkout' => "Stok {$product->name} tidak mencukupi.",
                    ]);
                }

                $unitPrice = (int) $product->price;
                $quantity = (int) $cartItem->quantity;
                $lineSubtotal = $unitPrice * $quantity;
                $itemsSubtotal += $lineSubtotal;

                $orderLines[] = [
                    'product_id' => (string) $product->getKey(),
                    'product_name' => $product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $shippingFee = (int) $storeSnapshot['shipping_fee'];
            $total = $itemsSubtotal + $shippingFee;

            $order = Order::query()->forceCreate([
                'user_id' => $currentActor->id,
                'status' => OrderStatus::MenungguPembayaran,
                'recipient_name' => $shipping['recipient_name'],
                'recipient_phone' => $shipping['recipient_phone'],
                'shipping_address' => $shipping['address'],
                'shipping_landmark' => $shipping['landmark'],
                'shipping_village' => $shipping['village'],
                'shipping_district' => $shipping['district'],
                'shipping_regency' => $shipping['regency'],
                'shipping_province' => $shipping['province'],
                'note' => $cleanNote,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'expires_at' => now()->addHour(),
                'qris_image_path' => $storeSnapshot['qris_image_path'],
            ]);

            foreach ($orderLines as $line) {
                OrderItem::query()->forceCreate([
                    'order_id' => (string) $order->getKey(),
                    'product_id' => $line['product_id'],
                    'product_name' => $line['product_name'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            CartItem::query()->where('user_id', $currentActor->id)->delete();

            AuditLog::query()->forceCreate([
                'actor_id' => $currentActor->id,
                'actor_username' => $currentActor->username,
                'actor_role' => $currentActor->role->value,
                'action' => AuditAction::OrderCreated,
                'target_type' => 'order',
                'target_id' => (string) $order->getKey(),
                'target_label' => (string) $order->getKey(),
                'metadata' => [
                    'status' => $order->status->value,
                    'total' => $order->total,
                    'item_count' => count($orderLines),
                ],
                'ip_address' => $ipAddress,
                'created_at' => now(),
            ]);

            return $order;
        });
    }

    /**
     * @return ?array{
     *     recipient_name: string,
     *     recipient_phone: string,
     *     address: string,
     *     landmark: ?string,
     *     village: string,
     *     district: string,
     *     regency: string,
     *     province: string
     * }
     */
    private function resolveShippingSnapshot(User $user): ?array
    {
        $name = trim((string) $user->full_name);
        $phone = trim((string) $user->phone);
        $address = trim((string) $user->address);
        $village = (string) $user->village;
        $area = config('service_areas.villages.'.$village);

        if ($name === '' || mb_strlen($name) > 100) {
            return null;
        }

        if ($phone === '' || mb_strlen($phone) > 20 || preg_match('/\A\+?[0-9]+\z/', $phone) !== 1) {
            return null;
        }

        if ($address === '' || mb_strlen($address) > 255 || ! is_array($area)) {
            return null;
        }

        $landmarkRaw = $user->delivery_landmark !== null ? trim($user->delivery_landmark) : '';
        if (mb_strlen($landmarkRaw) > 255) {
            return null;
        }

        return [
            'recipient_name' => $name,
            'recipient_phone' => $phone,
            'address' => $address,
            'landmark' => $landmarkRaw !== '' ? $landmarkRaw : null,
            'village' => $village,
            'district' => (string) $area['district'],
            'regency' => (string) $area['regency'],
            'province' => (string) config('service_areas.province'),
        ];
    }
}
