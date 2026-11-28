<?php

namespace App\Http\Controllers;

use App\Http\Requests\Checkout\CheckoutRequest;
use App\Models\Order;
use App\Services\Checkout;
use App\Services\ImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CheckoutController extends Controller
{
    public function show(Request $request, Checkout $checkout): Response
    {
        $summary = $checkout->preview($request->user());

        return response()->view('checkout.show', $summary)
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(CheckoutRequest $request, Checkout $checkout): RedirectResponse
    {
        $order = $checkout->placeOrder(
            $request->user(),
            $request->validated('note'),
            $request->ip(),
        );

        return redirect()->route('checkout.summary', $order)
            ->with('status', 'Pesanan berhasil dibuat. Selesaikan pembayaran sebelum batas waktu berakhir.');
    }

    public function summary(Order $order, ImageUpload $images): Response
    {
        Gate::authorize('view', $order);
        $order->load('items');

        return response()->view('checkout.summary', [
            'order' => $order,
            'hasQris' => $images->exists($order->qris_image_path),
            'hasProof' => $images->exists($order->payment_proof_path),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function qris(Order $order, ImageUpload $images): Response
    {
        Gate::authorize('view', $order);
        abort_unless($images->exists($order->qris_image_path), 404);

        return response($images->contents($order->qris_image_path), 200, [
            'Content-Type' => str_ends_with($order->qris_image_path, '.png') ? 'image/png' : 'image/jpeg',
            'Content-Disposition' => 'inline; filename="qris.'.(str_ends_with($order->qris_image_path, '.png') ? 'png' : 'jpg').'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
