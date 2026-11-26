<x-layouts.customer title="Katalog" :full-bleed="true">

    <section aria-labelledby="judul-warung" class="bg-brand text-white">

        <div class="mx-auto grid max-w-7xl items-center gap-6 px-4 py-8 sm:px-8 md:grid-cols-[minmax(0,1.35fr)_minmax(15rem,1fr)] md:gap-10 md:py-12 lg:py-16">

            <div>

                <h1 id="judul-warung" class="text-[clamp(2.7rem,7vw,5rem)] leading-[.98] font-extrabold tracking-[-.055em]">Belanja dekat.<br>Diantar ke rumah.</h1>

                <p class="mt-5 max-w-[42ch] text-sm leading-6 text-brand-soft sm:text-base">Kebutuhan harian, dari Warung Komok untuk rumahmu. Kami antar ke wilayah pengantaran di bawah ini.</p>

            </div>

            <section aria-labelledby="wilayah-heading" class="delivery-slip relative mb-2 w-full max-w-md rounded-t-xl bg-white p-4 text-ink sm:p-5 md:max-w-[25rem] md:justify-self-end">

                <h2 id="wilayah-heading" class="flex items-center gap-2 font-bold tracking-tight text-brand"><x-icon name="pin" />Wilayah pengantaran</h2>

                <ul class="my-3 grid grid-cols-2 gap-x-3 gap-y-2 border-y border-dashed border-line py-3 text-xs leading-5 font-semibold md:grid-cols-1 md:text-sm">

                    @foreach(config('service_areas.villages') as $village => $area)

                        <li>{{ $village }}</li>

                    @endforeach

                </ul>

                <p class="text-sm text-muted">Lampung, Indonesia</p>

            </section>

        </div>

    </section>

    <section aria-labelledby="produk-heading" class="mx-auto grid w-full max-w-7xl gap-6 px-4 pt-8 pb-12 sm:px-8 sm:pt-10">

        <div class="flex flex-wrap items-end justify-between gap-3">

            <h2 id="produk-heading" class="text-[clamp(1.5rem,3vw,2rem)] leading-tight font-bold tracking-[-.045em]">Produk warung</h2>

            @if($products->total() > 0)

                <p class="text-sm text-muted">{{ $products->total() }} produk tersedia</p>

            @endif

        </div>

        @if($errors->any())

            <x-alert :error="true" title="Keranjang belum dapat diperbarui">

                <ul class="list-disc pl-5">

                    @foreach($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </x-alert>

        @endif

        @if($products->isEmpty())

            <x-empty-state title="Produk belum tersedia" description="Cek lagi nanti untuk melihat produk yang tersedia." icon="bag" />

        @else

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">

                @foreach($products as $product)

                    <article class="flex flex-col overflow-hidden rounded-xl border border-line bg-white">

                        <div class="aspect-[4/3] w-full overflow-hidden border-b border-line bg-paper">

                            @if($product->photo_path)

                                <img src="{{ route('products.photo', $product) }}" alt="{{ $product->name }}" class="h-full w-full object-cover" loading="lazy">

                            @else

                                <div class="grid h-full w-full place-items-center text-muted">

                                    <x-icon name="bag" class="size-8" />

                                </div>

                            @endif

                        </div>

                        <div class="flex flex-1 flex-col justify-between gap-4 p-4">

                            <div>

                                <div class="flex items-start justify-between gap-2">

                                    <h3 class="text-base font-bold tracking-tight text-ink">{{ $product->name }}</h3>

                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $product->stock > 0 ? 'bg-paper text-ink' : 'bg-brand-soft text-brand' }}">

                                        {{ $product->stock > 0 ? 'Stok '.$product->stock : 'Habis' }}

                                    </span>

                                </div>

                                <p class="mt-1.5 line-clamp-2 text-sm leading-5 text-muted">{{ $product->description }}</p>

                            </div>

                            <div class="space-y-3">

                                <p class="text-lg font-extrabold tracking-tight text-ink tabular-nums">

                                    Rp{{ number_format($product->price, 0, ',', '.') }}

                                </p>

                                @if(auth()->user()?->role === \App\UserRole::Pembeli && ! auth()->user()->isLocked())

                                    @if($product->stock > 0)

                                        <form method="POST" action="{{ route('cart.store') }}" class="flex items-center gap-2">

                                            @csrf

                                            <input type="hidden" name="product_id" value="{{ $product->getKey() }}">

                                            <label for="add-qty-{{ $product->getKey() }}" class="sr-only">Jumlah {{ $product->name }}</label>

                                            <input

                                                id="add-qty-{{ $product->getKey() }}"

                                                name="quantity"

                                                type="number"

                                                min="1"

                                                max="{{ $product->stock }}"

                                                value="1"

                                                class="min-h-11 w-16 rounded-lg border border-control bg-white px-2 py-2 text-center text-sm font-semibold tabular-nums"

                                            >

                                            <x-button type="submit" variant="primary" class="flex-1">Tambah</x-button>

                                        </form>

                                    @else

                                        <x-button type="button" variant="secondary" class="w-full" disabled>Stok habis</x-button>

                                    @endif

                                @endif

                            </div>

                        </div>

                    </article>

                @endforeach

            </div>



            @if($products->hasPages())

                <div class="pt-2">{{ $products->links() }}</div>

            @endif

        @endif

    </section>

</x-layouts.customer>

