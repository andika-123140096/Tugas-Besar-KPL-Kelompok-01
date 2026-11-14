<x-layouts.customer title="Kebutuhan harian dari warung dekat rumah">
    <section aria-labelledby="judul-warung" class="max-w-3xl pb-14 sm:pb-18">
        <h1 id="judul-warung" class="max-w-2xl text-4xl leading-tight font-semibold tracking-tight sm:text-5xl sm:leading-[1.15]">Kebutuhan harian,<br class="hidden sm:block"> dari warung dekat rumah.</h1>
        <p class="mt-6 max-w-xl text-base leading-8 text-muted sm:text-lg">Belanja di Warung Komok, lalu kami antar ke alamatmu di wilayah layanan.</p>
        <details class="mt-7 max-w-xl">
            <summary class="w-fit rounded-sm text-sm font-medium text-brand">Lihat wilayah pengantaran</summary>
            <div class="mt-4 border-l-2 border-brand pl-5 text-sm leading-7 text-muted">
                <ul class="space-y-1">@foreach(config('service_areas.villages') as $village => $area)<li>{{ $village }}</li>@endforeach</ul>
                <p class="mt-3">Lampung, Indonesia.</p>
            </div>
        </details>
    </section>
    <section aria-label="Daftar produk" class="border-t border-line pt-9">
        <div class="mb-7 flex items-center justify-between"><h2 class="text-xl font-semibold tracking-tight">Pilihan dari warung</h2></div>
        <x-empty-state title="Produk belum tersedia" description="Daftar produk Warung Komok akan hadir di sini." />
    </section>
</x-layouts.customer>
