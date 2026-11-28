<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\RejectOrderRequest;
use App\Models\Order;
use App\OrderStatus;
use App\Services\ImageUpload;
use App\Services\OrderWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manageOrders', Order::class);

        $statusParam = $request->query('status');
        $activeStatus = is_string($statusParam) ? OrderStatus::tryFrom($statusParam) : null;

        $orders = Order::query()
            ->when($activeStatus !== null, fn ($query) => $query->where('status', $activeStatus->value))
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($activeStatus !== null ? ['status' => $activeStatus->value] : []);

        return response()->view('staff.orders.index', [
            'orders' => $orders,
            'activeStatus' => $activeStatus,
            'statuses' => OrderStatus::cases(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function show(Order $order, ImageUpload $images): Response
    {
        Gate::authorize('manageOrders', Order::class);
        $order->load(['items', 'verifier', 'user']);

        return response()->view('staff.orders.show', [
            'order' => $order,
            'hasQris' => $images->exists($order->qris_image_path),
            'hasProof' => $images->exists($order->payment_proof_path),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function qris(Order $order, ImageUpload $images): Response
    {
        Gate::authorize('manageOrders', Order::class);

        return $images->inlineResponse($order->qris_image_path, 'qris');
    }

    public function paymentProof(Order $order, ImageUpload $images): Response
    {
        Gate::authorize('manageOrders', Order::class);

        return $images->inlineResponse($order->payment_proof_path, 'bukti-pembayaran');
    }

    public function verify(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $workflow->verifyPayment($request->user(), $order, $request->ip());

        return redirect()
            ->route('staff.orders.show', $order)
            ->with('status', 'Pembayaran berhasil diverifikasi.');
    }

    public function reject(RejectOrderRequest $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $workflow->rejectPayment(
            $request->user(),
            $order,
            $request->validated('rejection_reason'),
            $request->ip(),
        );

        return redirect()
            ->route('staff.orders.show', $order)
            ->with('status', 'Pembayaran ditolak dan stok produk yang tersedia telah dikembalikan.');
    }

    public function ship(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $workflow->markShipped($request->user(), $order, $request->ip());

        return redirect()
            ->route('staff.orders.show', $order)
            ->with('status', 'Pesanan ditandai sedang dikirim.');
    }

    public function complete(Request $request, Order $order, OrderWorkflow $workflow): RedirectResponse
    {
        $workflow->markCompleted($request->user(), $order, $request->ip());

        return redirect()
            ->route('staff.orders.show', $order)
            ->with('status', 'Pesanan telah ditandai selesai.');
    }
}
