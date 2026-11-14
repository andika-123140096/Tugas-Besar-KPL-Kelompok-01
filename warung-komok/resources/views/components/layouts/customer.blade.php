@props(['title' => 'Warung Komok', 'breadcrumbs' => []])
@php($items = config('navigation.customer'))
<x-layouts.document :title="$title">
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-20 border-b border-line bg-white">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:h-18 lg:px-8">
                <x-brand />
                <nav aria-label="Navigasi utama" class="hidden items-center gap-2 lg:flex">
                    <x-navigation :items="$items" variant="navbar" />
                    @auth
                        <x-nav-link route="account.profile.edit" :current="request()->routeIs('account.*')" icon="settings">Akun</x-nav-link>
                        <form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="quiet">Keluar</x-button></form>
                    @else
                        <span aria-hidden="true" class="mx-2 h-5 border-l border-line"></span>
                        <x-nav-link route="login">Masuk</x-nav-link>
                        <x-button :href="route('register')">Daftar</x-button>
                    @endauth
                </nav>
                <x-button variant="quiet" :icon-only="true" class="lg:hidden" aria-label="Buka menu" aria-controls="mobile-navigation" aria-expanded="false" data-dialog-open="mobile-navigation" data-navigation-open hidden><x-icon name="menu" /></x-button>
            </div>
        </header>
        <noscript><nav aria-label="Navigasi tanpa JavaScript" class="flex flex-wrap gap-2 border-b border-line p-4 lg:hidden"><x-navigation :items="$items" variant="navbar" />@auth<x-nav-link route="account.profile.edit">Akun</x-nav-link><form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="quiet">Keluar</x-button></form>@else<x-nav-link route="login">Masuk</x-nav-link><x-nav-link route="register">Daftar</x-nav-link>@endauth</nav></noscript>
        <main id="konten-utama" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
            @if(count($breadcrumbs))<x-breadcrumbs :items="$breadcrumbs" class="mb-5" />@endif
            {{ $slot }}
        </main>
        <footer class="border-t border-line">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-5 text-xs leading-6 text-muted sm:px-6 lg:px-8">
                <p class="font-medium text-ink">Warung Komok</p>
                <p>Way Huwi dan sekitarnya, Lampung.</p>
            </div>
        </footer>
        <x-navigation-drawer :items="$items" />
    </div>
</x-layouts.document>
