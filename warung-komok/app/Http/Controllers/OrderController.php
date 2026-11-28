<?php

namespace App\Http\Controllers;

use App\Http\Requests\Order\UploadPaymentProofRequest;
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
        Gate::authorize('viewAny', Order::class);

        $statusParam = $request->query('status');
        $activeStatus = is_string($statusParam) ? OrderStatus::tryFrom($statusParam) : null;

        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->when($activeStatus !== null, fn ($query) => $query->where('status', $activeStatus->value))
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($activeStatus !== null ? ['status' => $activeStatus->value] : []);

        return response()->view('orders.index', [
            'orders' => $orders,
            'activeStatus' => $activeStatus,
            'statuses' => OrderStatus::cases(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function show(Order $order, ImageUpload $images): Response
    {
        Gate::authorize('view', $order);
        $order->load('items');

        return response()->view('orders.show', [
            'order' => $order,
            'hasQris' => $images->exists($order->qris_image_path),
            'hasProof' => $images->exists($order->payment_proof_path),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function qris(Order $order, ImageUpload $images): Response
    {
        Gate::authorize('view', $order);

        return $images->inlineResponse($order->qris_image_path, 'qris');
    }

    public function paymentProof(Order $order, ImageUpload $images): Response
    {
        Gate::authorize('view', $order);

        return $images->inlineResponse($order->payment_proof_path, 'bukti-pembayaran');
    }

    public function uploadPaymentProof(
        UploadPaymentProofRequest $request,
        Order $order,
        OrderWorkflow $workflow,
    ): RedirectResponse {
        $workflow->uploadPaymentProof(
            $request->user(),
            $order,
            $request->file('payment_proof'),
            $request->ip(),
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi staf.');
    }
}
