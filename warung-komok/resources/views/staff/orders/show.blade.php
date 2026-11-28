<x-layouts.workspace title="Detail pesanan">
    <x-page-header title="Detail pesanan" description="Periksa bukti pembayaran dan pastikan nominal sesuai sebelum memutuskan verifikasi.">
        <x-slot:actions>
            <x-button :href="route('staff.orders.index')" variant="secondary">Kembali ke daftar pesanan</x-button>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <x-alert class="mb-6" :title="session('status')" />
    @endif

    @if($errors->any())
        <x-alert class="mb-6" :error="true" title="Perubahan status belum dapat diproses">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_24rem]">
        <div class="space-y-6">
            <x-order-detail-sections :order="$order" :show-account="true" />

            <section aria-labelledby="ringkasan-nominal-heading" class="rounded-xl border border-line bg-white p-5 sm:p-6">
                <h2 id="ringkasan-nominal-heading" class="text-base font-bold tracking-tight text-ink">Ringkasan tagihan</h2>
                <dl class="mt-4 space-y-3 border-t border-dashed border-line pt-4 text-sm">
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
            </section>
        </div>

        <aside aria-labelledby="verifikasi-pesanan-heading" class="space-y-6 rounded-xl border border-line bg-surface p-5 sm:p-6">
            <div>
                <h2 id="verifikasi-pesanan-heading" class="text-lg font-bold tracking-tight text-ink">Bukti pembayaran</h2>

                @if($hasProof)
                    <div class="mt-4 overflow-hidden rounded-xl border border-line bg-white p-3">
                        <img src="{{ route('staff.orders.payment-proof', $order) }}" alt="Bukti pembayaran pesanan {{ $order->getKey() }}" class="mx-auto max-h-80 w-full object-contain">
                    </div>
                @else
                    <p class="mt-3 text-sm leading-6 text-muted">Pembeli belum mengunggah bukti pembayaran.</p>
                @endif

                @if($hasQris)
                    <details class="mt-4 rounded-xl border border-line bg-white p-3">
                        <summary class="text-sm font-semibold text-ink">Lihat QRIS pesanan</summary>
                        <div class="mt-3 border-t border-line pt-3">
                            <img src="{{ route('staff.orders.qris', $order) }}" alt="Kode QRIS pesanan {{ $order->getKey() }}" class="mx-auto max-h-56 w-auto object-contain">
                        </div>
                    </details>
                @endif
            </div>

            <div class="border-t border-line pt-5">
                <h3 class="text-base font-bold tracking-tight text-ink">Keputusan & pemenuhan</h3>

                @if($order->status === App\OrderStatus::MenungguVerifikasi)
                    <div class="mt-4 space-y-5">
                        <form method="POST" action="{{ route('staff.orders.verify', $order) }}">
                            @csrf
                            <x-button type="submit" variant="primary" class="w-full">Verifikasi pembayaran</x-button>
                        </form>

                        <form method="POST" action="{{ route('staff.orders.reject', $order) }}" class="space-y-3 border-t border-dashed border-line pt-4">
                            @csrf
                            <x-field name="rejection_reason" label="Alasan penolakan" hint="Wajib diisi jika menolak, maksimal 200 karakter. Stok produk yang masih ada akan dikembalikan.">
                                <x-textarea name="rejection_reason" rows="3" maxlength="200" required :invalid="$errors->has('rejection_reason')">{{ old('rejection_reason') }}</x-textarea>
                            </x-field>
                            <x-button type="submit" variant="danger" class="w-full">Tolak pembayaran</x-button>
                        </form>
                    </div>
                @elseif($order->status === App\OrderStatus::Dibayar)
                    <form method="POST" action="{{ route('staff.orders.ship', $order) }}" class="mt-4">
                        @csrf
                        <x-button type="submit" variant="primary" class="w-full">Tandai sedang dikirim</x-button>
                    </form>
                @elseif($order->status === App\OrderStatus::Dikirim)
                    <form method="POST" action="{{ route('staff.orders.complete', $order) }}" class="mt-4">
                        @csrf
                        <x-button type="submit" variant="primary" class="w-full">Tandai pesanan selesai</x-button>
                    </form>
                @else
                    <p class="mt-3 text-sm leading-6 text-muted">Tidak ada aksi status lanjutan untuk status {{ $order->status->label() }}.</p>
                @endif

                @if($order->verified_by !== null || $order->rejection_reason || $order->completed_at)
                    <dl class="mt-5 space-y-2 border-t border-line pt-4 text-xs leading-5">
                        @if($order->verified_by !== null || in_array($order->status, [App\OrderStatus::Dibayar, App\OrderStatus::Dikirim, App\OrderStatus::Selesai, App\OrderStatus::Ditolak], true))
                            <div>
                                <dt class="font-semibold text-muted">Petugas verifikasi</dt>
                                <dd class="text-ink">{{ $order->verifier?->username ?? 'Staf dihapus' }}</dd>
                            </div>
                        @endif
                        @if($order->rejection_reason)
                            <div>
                                <dt class="font-semibold text-muted">Alasan penolakan</dt>
                                <dd class="text-brand">{{ $order->rejection_reason }}</dd>
                            </div>
                        @endif
                        @if($order->completed_at)
                            <div>
                                <dt class="font-semibold text-muted">Waktu selesai</dt>
                                <dd class="text-ink tabular-nums">{{ $order->completed_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd>
                            </div>
                        @endif
                    </dl>
                @endif
            </div>
        </aside>
    </div>
</x-layouts.workspace>
