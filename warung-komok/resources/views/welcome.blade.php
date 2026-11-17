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
    <section aria-labelledby="produk-heading" class="mx-auto grid w-full max-w-7xl gap-4 px-4 pt-8 pb-10 sm:px-8 sm:pt-10">
        <h2 id="produk-heading" class="text-[clamp(1.5rem,3vw,2rem)] leading-tight font-bold tracking-[-.045em]">Produk warung</h2>
        <x-empty-state title="Produk belum tersedia" description="Cek lagi nanti untuk melihat produk yang tersedia." icon="bag" />
    </section>
</x-layouts.customer>
