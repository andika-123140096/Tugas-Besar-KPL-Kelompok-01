<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderWorkflow
{
    public function __construct(private ImageUpload $images) {}

    /**
     * Store a buyer's payment proof image and move the order to menunggu_verifikasi.
     */
    public function uploadPaymentProof(User $actor, Order $order, UploadedFile $file, ?string $ipAddress): Order
    {
        Gate::forUser($actor)->authorize('uploadProof', $order);

        if ($order->status !== OrderStatus::MenungguPembayaran) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Bukti pembayaran hanya dapat diunggah saat pesanan menunggu pembayaran.',
            ]);
        }

        if (! $order->expires_at->isFuture()) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Batas waktu pembayaran pesanan ini telah berakhir.',
            ]);
        }

        $newPath = $this->images->store($file, 'payment_proof', enforceDimensionLimit: false);
        $commitPending = false;

        try {
            $updated = DB::transaction(function () use ($actor, $order, $newPath, $ipAddress, &$commitPending): Order {
                $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
                Gate::forUser($currentActor)->authorize('uploadProof', $order);

                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());

                if ($lockedOrder->status !== OrderStatus::MenungguPembayaran) {
                    throw ValidationException::withMessages([
                        'payment_proof' => 'Bukti pembayaran hanya dapat diunggah saat pesanan menunggu pembayaran.',
                    ]);
                }

                if (! $lockedOrder->expires_at->isFuture()) {
                    throw ValidationException::withMessages([
                        'payment_proof' => 'Batas waktu pembayaran pesanan ini telah berakhir.',
                    ]);
                }

                $affected = Order::query()
                    ->whereKey($lockedOrder->getKey())
                    ->where('status', OrderStatus::MenungguPembayaran->value)
                    ->update([
                        'status' => OrderStatus::MenungguVerifikasi->value,
                        'payment_proof_path' => $newPath,
                        'updated_at' => now(),
                    ]);

                if ($affected !== 1) {
                    throw ValidationException::withMessages([
                        'payment_proof' => 'Status pesanan berubah sebelum bukti pembayaran disimpan.',
                    ]);
                }

                $this->recordAudit(
                    $currentActor,
                    $lockedOrder,
                    AuditAction::OrderProofUploaded,
                    OrderStatus::MenungguPembayaran,
                    OrderStatus::MenungguVerifikasi,
                    $ipAddress,
                );

                $commitPending = true;

                return $lockedOrder->refresh();
            });
        } catch (Throwable $exception) {
            if (! $commitPending) {
                $this->images->discard($newPath);
            } else {
                Log::warning('Status commit bukti pembayaran belum dapat dipastikan; file dipertahankan.');
            }

            throw $exception;
        }

        return $updated;
    }

    /**
     * Confirm payment for an order awaiting verification.
     */
    public function verifyPayment(User $actor, Order $order, ?string $ipAddress): Order
    {
        return $this->transitionStatus(
            actor: $actor,
            order: $order,
            from: OrderStatus::MenungguVerifikasi,
            to: OrderStatus::Dibayar,
            action: AuditAction::OrderVerified,
            ipAddress: $ipAddress,
            setVerifier: true,
        );
    }

    /**
     * Reject payment with a mandatory reason and restore stock for remaining products.
     */
    public function rejectPayment(User $actor, Order $order, string $reason, ?string $ipAddress): Order
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '' || mb_strlen($cleanReason) > 200) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi maksimal 200 karakter.',
            ]);
        }

        return $this->transitionStatus(
            actor: $actor,
            order: $order,
            from: OrderStatus::MenungguVerifikasi,
            to: OrderStatus::Ditolak,
            action: AuditAction::OrderRejected,
            ipAddress: $ipAddress,
            reason: $cleanReason,
            setVerifier: true,
            restoreStock: true,
        );
    }

    /**
     * Mark a paid order as shipped.
     */
    public function markShipped(User $actor, Order $order, ?string $ipAddress): Order
    {
        return $this->transitionStatus(
            actor: $actor,
            order: $order,
            from: OrderStatus::Dibayar,
            to: OrderStatus::Dikirim,
            action: AuditAction::OrderShipped,
            ipAddress: $ipAddress,
        );
    }

    /**
     * Mark a shipped order as completed and set completed_at on first completion.
     */
    public function markCompleted(User $actor, Order $order, ?string $ipAddress): Order
    {
        return $this->transitionStatus(
            actor: $actor,
            order: $order,
            from: OrderStatus::Dikirim,
            to: OrderStatus::Selesai,
            action: AuditAction::OrderCompleted,
            ipAddress: $ipAddress,
            setCompletedAt: true,
        );
    }

    private function transitionStatus(
        User $actor,
        Order $order,
        OrderStatus $from,
        OrderStatus $to,
        AuditAction $action,
        ?string $ipAddress,
        ?string $reason = null,
        bool $setVerifier = false,
        bool $restoreStock = false,
        bool $setCompletedAt = false,
    ): Order {
        Gate::forUser($actor)->authorize('manageOrders', Order::class);

        return DB::transaction(function () use (
            $actor,
            $order,
            $from,
            $to,
            $action,
            $ipAddress,
            $reason,
            $setVerifier,
            $restoreStock,
            $setCompletedAt,
        ): Order {
            $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($currentActor)->authorize('manageOrders', Order::class);

            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->getKey());

            if ($lockedOrder->status !== $from) {
                throw ValidationException::withMessages([
                    'status' => 'Status pesanan saat ini ('.$lockedOrder->status->label().') tidak dapat diubah ke '.$to->label().'.',
                ]);
            }

            $now = now();
            $updates = [
                'status' => $to->value,
                'updated_at' => $now,
            ];

            if ($setVerifier) {
                $updates['verified_by'] = $currentActor->id;
            }
            if ($reason !== null) {
                $updates['rejection_reason'] = $reason;
            }
            if ($setCompletedAt && $lockedOrder->completed_at === null) {
                $updates['completed_at'] = $now;
            }

            $affected = Order::query()
                ->whereKey($lockedOrder->getKey())
                ->where('status', $from->value)
                ->update($updates);

            if ($affected !== 1) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan sudah diperbarui oleh proses lain.',
                ]);
            }

            if ($restoreStock) {
                $this->restoreOrderStock($lockedOrder);
            }

            $this->recordAudit($currentActor, $lockedOrder, $action, $from, $to, $ipAddress, $reason);

            return $lockedOrder->refresh();
        });
    }

    private function restoreOrderStock(Order $order): void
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

    private function recordAudit(
        User $actor,
        Order $order,
        AuditAction $action,
        OrderStatus $from,
        OrderStatus $to,
        ?string $ipAddress,
        ?string $reason = null,
    ): void {
        $metadata = [
            'from' => $from->value,
            'to' => $to->value,
        ];
        if ($reason !== null) {
            $metadata['reason'] = $reason;
        }

        AuditLog::query()->forceCreate([
            'actor_id' => $actor->id,
            'actor_username' => $actor->username,
            'actor_role' => $actor->role->value,
            'action' => $action,
            'target_type' => 'order',
            'target_id' => (string) $order->getKey(),
            'target_label' => (string) $order->getKey(),
            'metadata' => $metadata,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
