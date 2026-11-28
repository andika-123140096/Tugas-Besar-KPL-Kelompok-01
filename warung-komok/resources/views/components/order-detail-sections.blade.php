@props(['order', 'showAccount' => false])
<div class="space-y-6">
    <section aria-labelledby="detail-pesanan-heading" class="rounded-xl border border-line bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
            <div class="min-w-0">
                <h2 id="detail-pesanan-heading" class="text-base font-bold tracking-tight text-ink">Pesanan #{{ $order->getKey() }}</h2>
                <p class="mt-1 text-xs text-muted tabular-nums">
                    Dibuat {{ $order->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                    @if($order->status === App\OrderStatus::MenungguPembayaran)
                        &middot; Batas bayar {{ $order->expires_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                    @endif
                </p>
            </div>
            <x-order-status :status="$order->status" />
        </div>

        <dl class="mt-4 space-y-3 text-sm leading-6">
            @if($showAccount && $order->user)
                <div>
                    <dt class="text-xs font-semibold text-muted">Akun pembeli</dt>
                    <dd class="font-medium text-ink">{{ $order->user->full_name }} ({{ $order->user->username }})</dd>
                </div>
            @endif
            <div>
                <dt class="text-xs font-semibold text-muted">Penerima & alamat pengiriman</dt>
                <dd class="font-bold text-ink">{{ $order->recipient_name }} <span class="font-normal text-muted">({{ $order->recipient_phone }})</span></dd>
                <dd class="text-ink">{{ $order->shipping_address }}</dd>
                @if($order->shipping_landmark)
                    <dd class="text-muted">Patokan: {{ $order->shipping_landmark }}</dd>
                @endif
                <dd class="text-muted">{{ $order->shipping_village }}, {{ $order->shipping_district }}, {{ $order->shipping_regency }}, {{ $order->shipping_province }}</dd>
            </div>
            @if($order->note)
                <div>
                    <dt class="text-xs font-semibold text-muted">Catatan pembeli</dt>
                    <dd class="text-ink">{{ $order->note }}</dd>
                </div>
            @endif
        </dl>
    </section>

    <section aria-labelledby="item-pesanan-heading" class="overflow-hidden rounded-xl border border-line bg-white">
        <div class="border-b border-line px-5 py-4 sm:px-6">
            <h2 id="item-pesanan-heading" class="text-base font-bold tracking-tight text-ink">Rincian barang</h2>
        </div>

        <ul class="divide-y divide-line">
            @foreach($order->items as $item)
                <li class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-ink">{{ $item->product_name }}</p>
                        <p class="text-xs leading-5 text-muted tabular-nums">{{ $item->quantity }} &times; Rp{{ number_format($item->unit_price, 0, ',', '.') }}</p>
                    </div>
                    <p class="shrink-0 text-sm font-bold text-ink tabular-nums">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</p>
                </li>
            @endforeach
        </ul>
    </section>
</div>
