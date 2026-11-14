<x-layouts.customer title="Kebutuhan harian dari warung dekat rumah">
    <section aria-labelledby="judul-warung" class="grid gap-8 border-b border-line pt-3 pb-9 sm:pt-5 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-center lg:gap-16 lg:pt-7 lg:pb-12">
        <div>
            <h1 id="judul-warung" class="max-w-xl text-[2rem] leading-[1.2] font-semibold tracking-tight sm:text-4xl lg:text-[2.75rem]">Kebutuhan harian,<br>dari warung dekat rumah.</h1>
            <p class="mt-4 max-w-md text-sm leading-7 text-muted sm:text-base">Belanja di Warung Komok, lalu kami antar ke alamatmu di wilayah layanan.</p>
            <a href="#wilayah-pengantaran" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-sm text-sm font-medium text-brand underline-offset-4 hover:underline"><x-icon name="pin" class="size-4" />Lihat wilayah pengantaran</a>
        </div>
        <section id="wilayah-pengantaran" aria-labelledby="wilayah-heading" class="rounded-lg bg-surface p-5 sm:p-6">
            <h2 id="wilayah-heading" class="text-sm font-semibold">Wilayah pengantaran</h2>
            <ul class="mt-3 grid grid-cols-2 gap-x-5 gap-y-2 text-sm leading-6 text-muted lg:grid-cols-1">
                @foreach(config('service_areas.villages') as $village => $area)<li>{{ $village }}</li>@endforeach
            </ul>
            <p class="mt-4 border-t border-line pt-3 text-xs leading-5 text-muted">Lampung, Indonesia.</p>
        </section>
    </section>
    <section aria-labelledby="produk-heading" class="py-8 lg:py-10">
        <h2 id="produk-heading" class="mb-5 text-xl font-semibold tracking-tight">Pilihan dari warung</h2>
        <x-empty-state title="Produk belum tersedia" description="Daftar produk Warung Komok akan tampil di sini saat tersedia." />
    </section>
</x-layouts.customer>
