<x-layouts.customer title="Checkout">
    <x-page-header title="Checkout pesanan" description="Pastikan alamat pengiriman dan daftar barang sudah sesuai sebelum pesanan dibuat.">
        <x-slot:actions>
            <x-button :href="route('cart.index')" variant="secondary">Kembali ke keranjang</x-button>
        </x-slot:actions>
    </x-page-header>

    @if($errors->any())
        <x-alert class="mb-6" :error="true" title="Checkout belum dapat diproses">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if($items->isEmpty())
        <x-empty-state title="Keranjang masih kosong" description="Tambahkan produk ke keranjang sebelum melakukan checkout." icon="bag">
            <x-button :href="route('home')" variant="primary">Lihat katalog</x-button>
        </x-empty-state>
    @else
        @php
            $hasUnavailable = $items->contains(fn ($item): bool => $item->product === null || $item->product->stock < $item->quantity);
            $canCheckout = $shipping !== null && $has_qris && ! $hasUnavailable;
        @endphp

        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="space-y-6">
                <section aria-labelledby="alamat-checkout-heading" class="rounded-xl border border-line bg-white p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                        <h2 id="alamat-checkout-heading" class="text-base font-bold tracking-tight text-ink">Alamat pengiriman</h2>
                        <x-button :href="route('account.address.edit')" variant="secondary">Ubah alamat</x-button>
                    </div>

                    @if($shipping === null)
                        <x-alert class="mt-4" :error="true" title="Profil atau alamat belum lengkap">
                            Lengkapi nama, nomor telepon, desa/kelurahan layanan, dan alamat lengkap sebelum membuat pesanan.
                        </x-alert>
                    @else
                        <dl class="mt-4 space-y-2 text-sm leading-6">
                            <div>
                                <dt class="sr-only">Penerima</dt>
                                <dd class="font-bold text-ink">{{ $shipping['recipient_name'] }} <span class="font-normal text-muted">({{ $shipping['recipient_phone'] }})</span></dd>
                            </div>
                            <div>
                                <dt class="sr-only">Alamat lengkap</dt>
                                <dd class="text-ink">{{ $shipping['address'] }}</dd>
                            </div>
                            @if($shipping['landmark'])
                                <div>
                                    <dt class="inline text-muted">Patokan:</dt>
                                    <dd class="inline text-ink">{{ $shipping['landmark'] }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt class="sr-only">Wilayah layanan</dt>
                                <dd class="text-muted">{{ $shipping['village'] }}, {{ $shipping['district'] }}, {{ $shipping['regency'] }}, {{ $shipping['province'] }}</dd>
                            </div>
                        </dl>
                    @endif
                </section>

                <section aria-labelledby="barang-checkout-heading" class="overflow-hidden rounded-xl border border-line bg-white">
                    <div class="border-b border-line px-5 py-4 sm:px-6">
                        <h2 id="barang-checkout-heading" class="text-base font-bold tracking-tight text-ink">Barang yang dipesan</h2>
                    </div>

                    <ul class="divide-y divide-line">
                        @foreach($items as $item)
                            @php($product = $item->product)
                            <li class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-ink">{{ $product?->name ?? 'Produk tidak tersedia' }}</p>
                                    <p class="text-xs leading-5 text-muted tabular-nums">
                                        @if($product)
                                            {{ $item->quantity }} &times; Rp{{ number_format($product->price, 0, ',', '.') }}
                                            @if($product->stock < $item->quantity)
                                                <span class="ml-2 font-semibold text-brand">(Stok tersisa {{ $product->stock }})</span>
                                            @endif
                                        @else
                                            <span class="font-semibold text-brand">Produk sudah dihapus</span>
                                        @endif
                                    </p>
                                </div>
                                <p class="shrink-0 text-sm font-bold text-ink tabular-nums">
                                    Rp{{ number_format(($product?->price ?? 0) * $item->quantity, 0, ',', '.') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" class="rounded-xl border border-line bg-white p-5 sm:p-6">
                    @csrf
                    <x-field name="note" label="Catatan pesanan (opsional)" hint="Maksimal 255 karakter, misalnya permintaan jam antar.">
                        <x-textarea name="note" maxlength="255" :invalid="$errors->has('note')">{{ old('note') }}</x-textarea>
                    </x-field>
                </form>
            </div>

            <aside aria-labelledby="ringkasan-checkout-heading" class="rounded-xl border border-line bg-surface p-5 sm:p-6 lg:sticky lg:top-24 lg:self-start">
                <h2 id="ringkasan-checkout-heading" class="text-lg font-bold tracking-tight text-ink">Ringkasan pembayaran</h2>

                @if(! $has_qris)
                    <x-alert class="mt-4" :error="true" title="QRIS belum tersedia">
                        Warung belum mengatur gambar QRIS pembayaran. Hubungi warung sebelum melanjutkan pesanan.
                    </x-alert>
                @endif

                <dl class="mt-4 space-y-3 border-y border-dashed border-line py-4 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-muted">Subtotal barang</dt>
                        <dd class="font-semibold text-ink tabular-nums">Rp{{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-muted">Ongkos kirim</dt>
                        <dd class="font-semibold text-ink tabular-nums">Rp{{ number_format($shipping_fee, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-dashed border-line pt-3">
                        <dt class="font-bold text-ink">Total bayar</dt>
                        <dd class="text-lg font-extrabold text-ink tabular-nums">Rp{{ number_format($total, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <p class="mt-4 text-xs leading-5 text-muted">Pesanan berstatus menunggu pembayaran dan berlaku selama 1 jam sejak dibuat.</p>

                <div class="mt-5">
                    <x-button type="submit" form="checkout-form" variant="primary" class="w-full" :disabled="! $canCheckout">Buat pesanan</x-button>
                </div>
            </aside>
        </div>
    @endif
</x-layouts.customer>
