<x-layouts.workspace title="Pesanan">
    <x-page-header title="Pesanan" description="Periksa bukti pembayaran pelanggan, konfirmasi pembayaran, dan perbarui status pengiriman." />

    <nav aria-label="Filter status pesanan" class="mb-6 flex flex-wrap gap-2">
        <a href="{{ route('staff.orders.index') }}" @class([
            'inline-flex min-h-10 items-center rounded-lg border px-3.5 py-1.5 text-sm font-semibold',
            'border-brand bg-brand-soft text-brand' => $activeStatus === null,
            'border-line bg-white text-muted hover:bg-surface hover:text-ink' => $activeStatus !== null,
        ]) @if($activeStatus === null) aria-current="page" @endif>
            Semua
        </a>
        @foreach($statuses as $status)
            <a href="{{ route('staff.orders.index', ['status' => $status->value]) }}" @class([
                'inline-flex min-h-10 items-center rounded-lg border px-3.5 py-1.5 text-sm font-semibold',
                'border-brand bg-brand-soft text-brand' => $activeStatus === $status,
                'border-line bg-white text-muted hover:bg-surface hover:text-ink' => $activeStatus !== $status,
            ]) @if($activeStatus === $status) aria-current="page" @endif>
                {{ $status->label() }}
            </a>
        @endforeach
    </nav>

    @if($orders->isEmpty())
        <x-empty-state :title="$activeStatus ? 'Tidak ada pesanan berstatus '.$activeStatus->label() : 'Belum ada pesanan'" description="Pesanan pelanggan akan muncul di sini setelah checkout dibuat." icon="receipt">
            @if($activeStatus)
                <x-button :href="route('staff.orders.index')" variant="secondary">Tampilkan semua pesanan</x-button>
            @endif
        </x-empty-state>
    @else
        <div class="hidden xl:block">
            <x-table caption="Daftar pesanan pelanggan">
                <x-slot:head>
                    <th scope="col" class="px-4 py-3 font-semibold">Pesanan</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Penerima & wilayah</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Total</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                    <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>
                </x-slot:head>
                @foreach($orders as $order)
                    <tr>
                        <td>
                            <p class="font-semibold text-ink">#{{ $order->getKey() }}</p>
                            <p class="text-xs text-muted tabular-nums">
                                {{ $order->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                &middot; {{ $order->items_count }} jenis barang
                            </p>
                            @if($order->status === App\OrderStatus::MenungguPembayaran)
                                <p class="mt-1 text-xs font-medium text-brand tabular-nums">Batas bayar {{ $order->expires_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                            @endif
                        </td>
                        <td>
                            <p class="font-medium text-ink">{{ $order->recipient_name }}</p>
                            <p class="text-xs text-muted">{{ $order->shipping_village }}</p>
                        </td>
                        <td class="font-semibold whitespace-nowrap tabular-nums">Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap"><x-order-status :status="$order->status" /></td>
                        <td class="text-right whitespace-nowrap">
                            <x-button variant="secondary" :href="route('staff.orders.show', $order)">Periksa</x-button>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        <ul class="grid gap-3 md:grid-cols-2 xl:hidden" aria-label="Daftar pesanan pelanggan">
            @foreach($orders as $order)
                <li class="rounded-xl border border-line bg-white p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">Pesanan #{{ $order->getKey() }}</p>
                            <time datetime="{{ $order->created_at->toIso8601String() }}" class="mt-1 block text-xs text-muted tabular-nums">
                                {{ $order->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                            </time>
                            @if($order->status === App\OrderStatus::MenungguPembayaran)
                                <p class="mt-1 text-xs font-medium text-brand tabular-nums">Batas bayar {{ $order->expires_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                            @endif
                        </div>
                        <x-order-status :status="$order->status" />
                    </div>
                    <dl class="mt-4 grid grid-cols-[5.5rem_minmax(0,1fr)] gap-x-3 gap-y-2 border-t border-line pt-3 text-sm leading-6">
                        <dt class="text-muted">Penerima</dt><dd class="wrap-anywhere font-medium">{{ $order->recipient_name }}</dd>
                        <dt class="text-muted">Wilayah</dt><dd class="wrap-anywhere">{{ $order->shipping_village }}</dd>
                        <dt class="text-muted">Barang</dt><dd>{{ $order->items_count }} jenis</dd>
                        <dt class="text-muted">Total</dt><dd class="font-bold tabular-nums">Rp{{ number_format($order->total, 0, ',', '.') }}</dd>
                    </dl>
                    <x-button variant="secondary" :href="route('staff.orders.show', $order)" class="mt-4 w-full">Periksa pesanan</x-button>
                </li>
            @endforeach
        </ul>

        @if($orders->hasPages())
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    @endif
</x-layouts.workspace>
