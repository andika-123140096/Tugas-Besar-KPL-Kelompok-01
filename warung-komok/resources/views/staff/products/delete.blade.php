<x-layouts.workspace title="Hapus produk">

    <x-page-header title="Hapus produk" description="Produk yang dihapus tidak lagi tampil di katalog." :back="route('staff.products.index')" />



    <div class="max-w-2xl">

        <div class="rounded-xl border border-line bg-paper p-4 sm:p-5">

            <p class="text-lg font-bold text-ink">{{ $product->name }}</p>

            <p class="mt-1 text-sm text-muted">{{ $product->description }}</p>

            <dl class="mt-4 flex flex-wrap gap-6 border-t border-line pt-3 text-sm">

                <div>

                    <dt class="text-xs text-muted">Harga</dt>

                    <dd class="font-semibold text-ink tabular-nums">Rp{{ number_format($product->price, 0, ',', '.') }}</dd>

                </div>

                <div>

                    <dt class="text-xs text-muted">Stok</dt>

                    <dd class="font-semibold text-ink tabular-nums">{{ $product->stock }} unit</dd>

                </div>

            </dl>

        </div>



        <p class="mt-6 rounded-xl border-l-4 border-brand bg-brand-soft p-4 text-sm leading-6 text-ink">

            Tindakan ini menghapus data produk secara permanen dan mencatatnya ke audit log.

        </p>



        <form method="POST" action="{{ route('staff.products.destroy', $product) }}" class="mt-6 flex flex-wrap gap-3">

            @csrf @method('DELETE')

            <x-button type="submit" variant="danger">Hapus produk</x-button>

            <x-button variant="secondary" :href="route('staff.products.index')">Batal</x-button>

        </form>

    </div>

</x-layouts.workspace>

