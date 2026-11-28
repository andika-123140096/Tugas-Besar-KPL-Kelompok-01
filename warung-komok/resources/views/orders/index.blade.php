<x-layouts.customer title="Pesanan saya">
    <x-page-header title="Pesanan saya" description="Pantau status pembayaran dan pengiriman pesanan kamu." />

    <nav aria-label="Filter status pesanan" class="mb-6 flex flex-wrap gap-2">
        <a href="{{ route('orders.index') }}" @class([
            'inline-flex min-h-10 items-center rounded-lg border px-3.5 py-1.5 text-sm font-semibold',
            'border-brand bg-brand-soft text-brand' => $activeStatus === null,
            'border-line bg-white text-muted hover:bg-surface hover:text-ink' => $activeStatus !== null,
        ]) @if($activeStatus === null) aria-current="page" @endif>
            Semua
        </a>
        @foreach($statuses as $status)
            <a href="{{ route('orders.index', ['status' => $status->value]) }}" @class([
                'inline-flex min-h-10 items-center rounded-lg border px-3.5 py-1.5 text-sm font-semibold',
                'border-brand bg-brand-soft text-brand' => $activeStatus === $status,
                'border-line bg-white text-muted hover:bg-surface hover:text-ink' => $activeStatus !== $status,
            ]) @if($activeStatus === $status) aria-current="page" @endif>
                {{ $status->label() }}
            </a>
        @endforeach
    </nav>

    @if($orders->isEmpty())
        <x-empty-state :title="$activeStatus ? 'Belum ada pesanan berstatus '.$activeStatus->label() : 'Belum ada pesanan'" description="Pesanan yang kamu buat dari keranjang akan tercatat di sini." icon="receipt">
            @if($activeStatus)
                <x-button :href="route('orders.index')" variant="secondary">Tampilkan semua pesanan</x-button>
            @else
                <x-button :href="route('home')" variant="primary">Lihat katalog</x-button>
            @endif
        </x-empty-state>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <article class="rounded-xl border border-line bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-3">
                                <h2 class="text-base font-bold tracking-tight text-ink">Pesanan #{{ $order->getKey() }}</h2>
                                <x-order-status :status="$order->status" />
                            </div>
                            <p class="mt-1 text-xs text-muted tabular-nums">
                                {{ $order->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                &middot; {{ $order->items_count }} jenis barang
                                &middot; {{ $order->shipping_village }}
                            </p>
                            @if($order->status === App\OrderStatus::MenungguPembayaran)
                                <p class="mt-1 text-xs font-medium text-brand tabular-nums">
                                    Batas bayar: {{ $order->expires_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </p>
                            @elseif($order->status === App\OrderStatus::Ditolak && $order->rejection_reason)
                                <p class="mt-2 text-sm text-brand">Alasan penolakan: {{ $order->rejection_reason }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-4">
                            <p class="text-base font-extrabold text-ink tabular-nums">Rp{{ number_format($order->total, 0, ',', '.') }}</p>
                            <x-button :href="route('orders.show', $order)" :variant="$order->status === App\OrderStatus::MenungguPembayaran ? 'primary' : 'secondary'">
                                {{ $order->status === App\OrderStatus::MenungguPembayaran ? 'Bayar & unggah bukti' : 'Lihat detail' }}
                            </x-button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if($orders->hasPages())
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    @endif
</x-layouts.customer>
