<x-layouts.customer title="Ringkasan pesanan">
    <x-page-header title="Ringkasan pesanan" description="Selesaikan pembayaran sesuai total di bawah sebelum batas waktu berakhir.">
        <x-slot:actions>
            <x-button :href="route('home')" variant="secondary">Kembali ke katalog</x-button>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <x-alert class="mb-6" :title="session('status')" />
    @endif

    <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6">
            <section aria-labelledby="detail-pesanan-heading" class="rounded-xl border border-line bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <div>
                        <h2 id="detail-pesanan-heading" class="text-base font-bold tracking-tight text-ink">Pesanan #{{ $order->getKey() }}</h2>
                        <p class="mt-1 text-xs text-muted">Batas pembayaran: {{ $order->expires_at->format('d M Y, H:i') }}</p>
                    </div>
                    <span class="rounded-full bg-brand-soft px-3 py-1 text-xs font-semibold text-brand">
                        {{ $order->status->label() }}
                    </span>
                </div>

                <dl class="mt-4 space-y-2 text-sm leading-6">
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
                        <div class="pt-2">
                            <dt class="text-xs font-semibold text-muted">Catatan</dt>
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

        <aside aria-labelledby="qris-pesanan-heading" class="rounded-xl border border-line bg-surface p-5 sm:p-6">
            <h2 id="qris-pesanan-heading" class="text-lg font-bold tracking-tight text-ink">Pembayaran QRIS</h2>

            <dl class="mt-4 space-y-3 border-y border-dashed border-line py-4 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Subtotal barang</dt>
                    <dd class="font-semibold text-ink tabular-nums">Rp{{ number_format($order->total - $order->shipping_fee, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Ongkos kirim</dt>
                    <dd class="font-semibold text-ink tabular-nums">Rp{{ number_format($order->shipping_fee, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-t border-dashed border-line pt-3">
                    <dt class="font-bold text-ink">Total tagihan</dt>
                    <dd class="text-lg font-extrabold text-ink tabular-nums">Rp{{ number_format($order->total, 0, ',', '.') }}</dd>
                </div>
            </dl>

            @if($hasQris)
                <div class="mt-5 overflow-hidden rounded-xl border border-line bg-white p-3">
                    <img src="{{ route('checkout.qris', $order) }}" alt="Kode QRIS pembayaran pesanan {{ $order->getKey() }}" class="mx-auto max-h-64 w-auto object-contain">
                </div>
            @else
                <p class="mt-4 text-xs leading-5 text-muted">Gambar QRIS belum tersedia.</p>
            @endif
        </aside>
    </div>
</x-layouts.customer>
