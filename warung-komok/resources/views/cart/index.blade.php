<x-layouts.customer title="Keranjang">
    <x-page-header title="Keranjang belanja" description="Periksa jumlah barang sebelum lanjut ke checkout. Harga dan stok dicek ulang dari katalog saat pesanan dibuat.">
        <x-slot:actions>
            <x-button :href="route('home')" variant="secondary">Kembali ke katalog</x-button>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <x-alert class="mb-6" :title="session('status')" />
    @endif

    @if($errors->any())
        <x-alert class="mb-6" :error="true" title="Periksa jumlah barang" >
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    @if($items->isEmpty())
        <x-empty-state title="Keranjang masih kosong" description="Pilih kebutuhan harian dari katalog warung terlebih dahulu." icon="bag">
            <x-button :href="route('home')" variant="primary">Lihat katalog</x-button>
        </x-empty-state>
    @else
        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <section aria-labelledby="daftar-keranjang-heading" class="overflow-hidden rounded-xl border border-line bg-white">
                <div class="border-b border-line px-5 py-4">
                    <h2 id="daftar-keranjang-heading" class="text-base font-bold tracking-tight text-ink">Daftar barang ({{ $items->sum('quantity') }})</h2>
                </div>

                <ul class="divide-y divide-line">
                    @foreach($items as $item)
                        @php($product = $item->product)
                        <li class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-start gap-4">
                                <div class="size-16 shrink-0 overflow-hidden rounded-lg border border-line bg-paper">
                                    @if($product?->photo_path)
                                        <img src="{{ route('products.photo', $product) }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="grid h-full w-full place-items-center text-muted">
                                            <x-icon name="bag" class="size-6" />
                                        </div>
                                    @endif
                                </div>

                                <div class="min-w-0 space-y-1">
                                    <p class="truncate text-base font-bold tracking-tight text-ink">{{ $product?->name ?? 'Produk tidak tersedia' }}</p>
                                    @if($product)
                                        <p class="text-sm text-muted tabular-nums">
                                            Rp{{ number_format($product->price, 0, ',', '.') }} / item
                                            <span class="mx-1.5 text-line">|</span>
                                            {{ $product->stock > 0 ? 'Stok '.$product->stock : 'Stok habis' }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
                                <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="qty-{{ $item->id }}" class="sr-only">Jumlah {{ $product?->name }}</label>
                                    <input
                                        id="qty-{{ $item->id }}"
                                        name="quantity"
                                        type="number"
                                        min="1"
                                        @if($product && $product->stock > 0) max="{{ $product->stock }}" @endif
                                        value="{{ $item->quantity }}"
                                        class="min-h-11 w-20 rounded-lg border border-control bg-white px-3 py-2 text-center text-sm font-semibold tabular-nums"
                                    >
                                    <x-button type="submit" variant="secondary">Simpan</x-button>
                                </form>

                                <p class="min-w-24 text-right text-base font-extrabold tracking-tight text-ink tabular-nums">
                                    Rp{{ number_format(($product?->price ?? 0) * $item->quantity, 0, ',', '.') }}
                                </p>

                                <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger">Hapus</x-button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <aside aria-labelledby="ringkasan-keranjang-heading" class="rounded-xl border border-line bg-surface p-5 sm:p-6 lg:sticky lg:top-24 lg:self-start">
                <h2 id="ringkasan-keranjang-heading" class="text-lg font-bold tracking-tight text-ink">Ringkasan sementara</h2>

                <dl class="mt-4 space-y-3 border-y border-dashed border-line py-4 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-muted">Total item</dt>
                        <dd class="font-semibold text-ink tabular-nums">{{ $items->sum('quantity') }} barang</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-muted">Subtotal barang</dt>
                        <dd class="text-base font-extrabold text-ink tabular-nums">Rp{{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <p class="mt-4 text-xs leading-5 text-muted">Ongkos kirim dan alamat pengantaran dihitung saat kamu masuk ke halaman checkout.</p>

                <div class="mt-5">
                    @if(Route::has('checkout.show'))
                        <x-button :href="route('checkout.show')" variant="primary" class="w-full">Lanjut ke checkout</x-button>
                    @else
                        <x-button type="button" variant="primary" class="w-full" disabled>Lanjut ke checkout</x-button>
                    @endif
                </div>
            </aside>
        </div>
    @endif
</x-layouts.customer>
