<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cart\AddCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Services\ShoppingCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CartController extends Controller
{
    public function index(Request $request, ShoppingCart $cart): Response
    {
        $items = $cart->itemsFor($request->user());
        $subtotal = $items->sum(fn (CartItem $item): int => ($item->product?->price ?? 0) * $item->quantity);

        return response()->view('cart.index', [
            'items' => $items,
            'subtotal' => $subtotal,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(AddCartItemRequest $request, ShoppingCart $cart): RedirectResponse
    {
        $cart->add(
            $request->user(),
            (string) $request->validated('product_id'),
            (int) $request->validated('quantity'),
        );

        return redirect()->route('cart.index')->with('status', 'Produk ditambahkan ke keranjang.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem, ShoppingCart $cart): RedirectResponse
    {
        $cart->updateQuantity($request->user(), $cartItem, (int) $request->validated('quantity'));

        return redirect()->route('cart.index')->with('status', 'Jumlah item keranjang diperbarui.');
    }

    public function destroy(Request $request, CartItem $cartItem, ShoppingCart $cart): RedirectResponse
    {
        Gate::authorize('manage', $cartItem);
        $cart->remove($request->user(), $cartItem);

        return redirect()->route('cart.index')->with('status', 'Item dihapus dari keranjang.');
    }
}
