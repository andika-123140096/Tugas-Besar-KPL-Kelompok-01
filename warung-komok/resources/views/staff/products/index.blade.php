<x-layouts.workspace title="Produk warung">

    <x-page-header title="Produk warung" description="Kelola katalog barang, harga satuan, dan ketersediaan stok.">

        <x-slot:actions>

            <x-button :href="route('staff.products.create')"><x-icon name="plus" />Tambah produk</x-button>

        </x-slot:actions>

    </x-page-header>



    @if(session('status'))<x-alert class="mb-6" :title="session('status')" />@endif



    @if($products->isEmpty())

        <x-empty-state title="Belum ada produk" description="Tambahkan produk pertama agar tampil di katalog warung." icon="bag">

            <x-button :href="route('staff.products.create')"><x-icon name="plus" />Tambah produk</x-button>

        </x-empty-state>

    @else

        <div class="hidden xl:block">

            <x-table caption="Daftar produk warung">

            <x-slot:head>

                <th scope="col" class="px-4 py-3 font-semibold">Produk</th>

                <th scope="col" class="px-4 py-3 font-semibold">Harga</th>

                <th scope="col" class="px-4 py-3 font-semibold">Stok</th>

                <th scope="col" class="px-4 py-3 text-right font-semibold">Aksi</th>

            </x-slot:head>

            @foreach($products as $product)

                <tr>

                    <td>

                        <div class="flex items-center gap-3">

                            <div class="size-12 shrink-0 overflow-hidden rounded-lg border border-line bg-paper">

                                @if($product->photo_path)

                                    <img src="{{ route('products.photo', $product) }}" alt="" class="h-full w-full object-cover">

                                @else

                                    <div class="grid h-full w-full place-items-center text-muted"><x-icon name="bag" /></div>

                                @endif

                            </div>

                            <div class="min-w-0">

                                <p class="font-semibold text-ink">{{ $product->name }}</p>

                                <p class="line-clamp-1 max-w-md text-xs text-muted">{{ $product->description }}</p>

                            </div>

                        </div>

                    </td>

                    <td class="font-semibold whitespace-nowrap tabular-nums">Rp{{ number_format($product->price, 0, ',', '.') }}</td>

                    <td class="whitespace-nowrap tabular-nums">

                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $product->stock > 0 ? 'bg-paper text-ink' : 'bg-brand-soft text-brand' }}">

                            {{ $product->stock }} unit

                        </span>

                    </td>

                    <td class="text-right whitespace-nowrap">

                        <div class="inline-flex items-center justify-end gap-2">

                            <x-button variant="secondary" :href="route('staff.products.edit', $product)">Ubah</x-button>

                            <x-button variant="quiet" :href="route('staff.products.destroy.confirm', $product)">Hapus</x-button>

                        </div>

                    </td>

                </tr>

            @endforeach

            </x-table>
        </div>

        <ul class="grid gap-3 md:grid-cols-2 xl:hidden" aria-label="Daftar produk warung">
            @foreach($products as $product)
                <li class="rounded-xl border border-line bg-white p-4">
                    <div class="flex items-start gap-3">
                        <div class="size-14 shrink-0 overflow-hidden rounded-lg border border-line bg-paper">
                            @if($product->photo_path)
                                <img src="{{ route('products.photo', $product) }}" alt="" class="h-full w-full object-cover">
                            @else
                                <div class="grid h-full w-full place-items-center text-muted"><x-icon name="bag" /></div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-ink wrap-anywhere">{{ $product->name }}</p>
                            <p class="mt-1 line-clamp-2 text-xs leading-5 text-muted">{{ $product->description }}</p>
                        </div>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 border-y border-line py-3 text-sm">
                        <div><dt class="text-xs text-muted">Harga</dt><dd class="mt-1 font-bold tabular-nums">Rp{{ number_format($product->price, 0, ',', '.') }}</dd></div>
                        <div><dt class="text-xs text-muted">Stok</dt><dd class="mt-1 font-semibold tabular-nums {{ $product->stock > 0 ? 'text-ink' : 'text-brand' }}">{{ $product->stock > 0 ? $product->stock.' unit' : 'Stok habis' }}</dd></div>
                    </dl>
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <x-button variant="secondary" :href="route('staff.products.edit', $product)" class="w-full">Ubah</x-button>
                        <x-button variant="quiet" :href="route('staff.products.destroy.confirm', $product)" class="w-full">Hapus</x-button>
                    </div>
                </li>
            @endforeach
        </ul>

        @if($products->hasPages())

            <div class="mt-6">{{ $products->links() }}</div>

        @endif

    @endif

</x-layouts.workspace>

