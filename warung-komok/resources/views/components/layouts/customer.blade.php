@props(['title' => 'Warung Komok'])
<x-layouts.document :title="$title">
    <header class="border-b border-line">
        <div class="mx-auto flex min-h-21 max-w-7xl flex-wrap items-center justify-between gap-4 px-6 py-4 lg:px-10">
            <x-brand />
            <nav aria-label="Navigasi utama" class="flex flex-wrap items-center gap-1 sm:gap-3">
                <x-nav-link route="home" :current="request()->routeIs('home')">Produk</x-nav-link>
                <x-nav-link route="cart.index">Keranjang</x-nav-link>
                <x-nav-link route="orders.index">Pesanan saya</x-nav-link>
                <x-nav-link route="account.profile.edit">Akun</x-nav-link>
            </nav>
        </div>
    </header>
    <main id="konten-utama" class="mx-auto min-h-[calc(100vh-180px)] max-w-7xl px-6 py-12 lg:px-10 lg:py-18">{{ $slot }}</main>
    <footer class="border-t border-line">
        <div class="mx-auto flex max-w-7xl flex-wrap justify-between gap-3 px-6 py-6 text-sm text-muted lg:px-10">
            <p>Warung Komok</p>
            <p>Way Huwi dan sekitarnya, Lampung.</p>
        </div>
    </footer>
</x-layouts.document>
