@props(['order', 'hasQris' => false, 'hasProof' => false])
@php
    $isAwaitingPayment = $order->status === App\OrderStatus::MenungguPembayaran;
    $isExpired = $isAwaitingPayment && $order->expires_at->isPast();
@endphp
<aside aria-labelledby="pembayaran-pesanan-heading" class="space-y-6 rounded-xl border border-line bg-surface p-5 sm:p-6">
    <div>
        <h2 id="pembayaran-pesanan-heading" class="text-lg font-bold tracking-tight text-ink">Pembayaran QRIS</h2>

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

        @if($isAwaitingPayment)
            @if($hasQris)
                <div class="mt-5 overflow-hidden rounded-xl border border-line bg-white p-3">
                    <img src="{{ route('orders.qris', $order) }}" alt="Kode QRIS pembayaran pesanan {{ $order->getKey() }}" class="mx-auto max-h-64 w-auto object-contain">
                </div>
            @else
                <p class="mt-4 text-xs leading-5 text-muted">Gambar QRIS belum tersedia.</p>
            @endif
        @endif
    </div>

    @if($isAwaitingPayment)
        <div class="border-t border-line pt-5">
            <h3 class="text-base font-bold tracking-tight text-ink">Unggah bukti pembayaran</h3>

            @if($isExpired)
                <x-alert class="mt-3" :error="true" title="Batas waktu pembayaran berakhir">
                    Pesanan melewati batas pembayaran 1 jam sehingga bukti pembayaran tidak dapat lagi dikirim.
                </x-alert>
            @else
                <form method="POST" action="{{ route('orders.payment-proof.store', $order) }}" enctype="multipart/form-data" class="mt-3 space-y-4">
                    @csrf
                    <x-field name="payment_proof" label="File bukti bayar" hint="JPEG atau PNG, maksimal 2 MiB (2.097.152 byte) dan 2048 × 2048 piksel.">
                        <input id="payment_proof" name="payment_proof" type="file" accept="image/jpeg,image/png" required @if($errors->has('payment_proof')) aria-invalid="true" @endif aria-describedby="payment_proof-hint payment_proof-error proof-local-error proof-preview-status" class="block min-h-11 w-full min-w-0 rounded-lg border border-control bg-white p-2 text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-1.5 file:font-semibold file:text-ink" data-proof-upload>
                    </x-field>

                    <p id="proof-local-error" class="text-sm leading-6 text-brand not-empty:mt-1" role="alert" data-proof-error></p>

                    <figure>
                        <div class="grid min-h-32 place-items-center rounded-xl border border-dashed border-control bg-white p-3">
                            <img alt="Pratinjau bukti pembayaran" class="max-h-56 w-full object-contain" hidden data-proof-preview>
                            <p class="max-w-48 text-center text-xs leading-5 text-muted" data-proof-empty>Pilih tangkapan layar atau foto bukti transfer untuk pratinjau.</p>
                        </div>
                        <figcaption id="proof-preview-status" class="mt-2 text-xs leading-5 text-muted" aria-live="polite" data-proof-status>Bukti pembayaran akan diperiksa manual oleh staf warung.</figcaption>
                    </figure>

                    <x-button type="submit" variant="primary" class="w-full">Kirim bukti pembayaran</x-button>
                </form>
            @endif
        </div>
    @elseif($hasProof)
        <div class="border-t border-line pt-5">
            <h3 class="text-base font-bold tracking-tight text-ink">Bukti pembayaran terkirim</h3>
            <div class="mt-3 overflow-hidden rounded-xl border border-line bg-white p-3">
                <img src="{{ route('orders.payment-proof', $order) }}" alt="Bukti pembayaran pesanan {{ $order->getKey() }}" class="mx-auto max-h-64 w-full object-contain">
            </div>
        </div>
    @endif
</aside>
