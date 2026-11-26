<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ShoppingCart
{
    /** @return Collection<int, CartItem> */
    public function itemsFor(User $actor): Collection
    {
        Gate::forUser($actor)->authorize('viewAny', CartItem::class);

        return CartItem::query()
            ->where('user_id', $actor->id)
            ->with('product')
            ->orderBy('id')
            ->get();
    }

    public function add(User $actor, string $productId, int $quantity): CartItem
    {
        Gate::forUser($actor)->authorize('create', CartItem::class);

        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah minimal 1.']);
        }

        return DB::transaction(function () use ($actor, $productId, $quantity): CartItem {
            $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($currentActor)->authorize('create', CartItem::class);

            $product = Product::query()->lockForUpdate()->find($productId);

            if ($product === null) {
                throw ValidationException::withMessages(['product_id' => 'Produk tidak ditemukan atau sudah dihapus.']);
            }

            $existing = CartItem::query()
                ->where('user_id', $currentActor->id)
                ->where('product_id', $product->getKey())
                ->lockForUpdate()
                ->first();

            $targetQuantity = ($existing?->quantity ?? 0) + $quantity;

            if ($product->stock < 1 || $targetQuantity > $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => $product->stock < 1
                        ? "Stok {$product->name} sedang habis."
                        : "Jumlah {$product->name} di keranjang melebihi stok tersedia ({$product->stock}).",
                ]);
            }

            if ($existing !== null) {
                $existing->quantity = $targetQuantity;
                $existing->save();

                return $existing;
            }

            $item = new CartItem;
            $item->user_id = $currentActor->id;
            $item->product_id = (string) $product->getKey();
            $item->quantity = $targetQuantity;
            $item->save();

            return $item;
        });
    }

    public function updateQuantity(User $actor, CartItem $item, int $quantity): CartItem
    {
        Gate::forUser($actor)->authorize('manage', $item);

        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah minimal 1.']);
        }

        return DB::transaction(function () use ($actor, $item, $quantity): CartItem {
            $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $lockedItem = CartItem::query()->lockForUpdate()->findOrFail($item->getKey());

            Gate::forUser($currentActor)->authorize('manage', $lockedItem);

            $product = Product::query()->lockForUpdate()->find($lockedItem->product_id);

            if ($product === null) {
                $lockedItem->delete();

                throw ValidationException::withMessages(['quantity' => 'Produk sudah dihapus dari katalog.']);
            }

            if ($product->stock < 1 || $quantity > $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => $product->stock < 1
                        ? "Stok {$product->name} sedang habis."
                        : "Jumlah {$product->name} melebihi stok tersedia ({$product->stock}).",
                ]);
            }

            $lockedItem->quantity = $quantity;
            $lockedItem->save();

            return $lockedItem;
        });
    }

    public function remove(User $actor, CartItem $item): void
    {
        Gate::forUser($actor)->authorize('manage', $item);

        DB::transaction(function () use ($actor, $item): void {
            $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $lockedItem = CartItem::query()->lockForUpdate()->findOrFail($item->getKey());

            Gate::forUser($currentActor)->authorize('manage', $lockedItem);

            $lockedItem->delete();
        });
    }
}
