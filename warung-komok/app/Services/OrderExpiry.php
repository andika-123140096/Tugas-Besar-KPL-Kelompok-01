<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;
use App\OrderStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrderExpiry
{
    public function expire(?CarbonInterface $now = null): int
    {
        $deadline = $now === null ? CarbonImmutable::now() : CarbonImmutable::instance($now);
        $expiredCount = 0;

        Order::query()
            ->where('status', OrderStatus::MenungguPembayaran->value)
            ->where('expires_at', '<=', $deadline)
            ->chunkById(100, function (Collection $orders) use ($deadline, &$expiredCount): void {
                foreach ($orders as $order) {
                    if ($this->expireOrder((string) $order->getKey(), $deadline)) {
                        $expiredCount++;
                    }
                }
            });

        return $expiredCount;
    }

    private function expireOrder(string $orderId, CarbonImmutable $deadline): bool
    {
        return DB::transaction(function () use ($orderId, $deadline): bool {
            $order = Order::query()->lockForUpdate()->find($orderId);

            if ($order === null
                || $order->status !== OrderStatus::MenungguPembayaran
                || $order->expires_at->isAfter($deadline)) {
                return false;
            }

            $affected = Order::query()
                ->whereKey($order->getKey())
                ->where('status', OrderStatus::MenungguPembayaran->value)
                ->where('expires_at', '<=', $deadline)
                ->update([
                    'status' => OrderStatus::Dibatalkan->value,
                    'updated_at' => $deadline,
                ]);

            if ($affected !== 1) {
                return false;
            }

            $this->restoreStock($order);

            AuditLog::query()->forceCreate([
                'actor_id' => null,
                'actor_username' => 'sistem',
                'actor_role' => 'sistem',
                'action' => AuditAction::OrderExpired,
                'target_type' => 'order',
                'target_id' => (string) $order->getKey(),
                'target_label' => (string) $order->getKey(),
                'metadata' => [
                    'from' => OrderStatus::MenungguPembayaran->value,
                    'to' => OrderStatus::Dibatalkan->value,
                ],
                'ip_address' => null,
                'created_at' => $deadline,
            ]);

            return true;
        }, attempts: 3);
    }

    private function restoreStock(Order $order): void
    {
        $items = $order->items()
            ->whereNotNull('product_id')
            ->orderBy('product_id')
            ->get();

        if ($items->isEmpty()) {
            return;
        }

        $productIds = $items->pluck('product_id')->unique()->sort()->values()->all();
        $products = Product::query()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            if ($item->product_id !== null && $products->has($item->product_id)) {
                Product::query()
                    ->whereKey($item->product_id)
                    ->increment('stock', $item->quantity);
            }
        }
    }
}
