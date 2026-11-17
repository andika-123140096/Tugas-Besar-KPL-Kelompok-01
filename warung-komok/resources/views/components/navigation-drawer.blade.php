@props(['items', 'workspace' => false])
<dialog id="mobile-navigation" aria-labelledby="mobile-navigation-title" class="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-[min(88vw,360px)] max-w-none border-0 border-l border-line bg-white p-0 text-ink shadow-xl motion-safe:open:animate-navigation-in backdrop:bg-ink/45" data-navigation-drawer>
    <div class="flex h-full flex-col p-4">
        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-line pb-3">
            <h2 id="mobile-navigation-title" class="sr-only">Menu navigasi</h2>
            <x-brand />
            <form method="dialog"><x-button variant="quiet" type="submit" :icon-only="true" autofocus aria-label="Tutup menu"><x-icon name="close" /></x-button></form>
        </div>
        <nav aria-label="{{ $workspace ? 'Navigasi ruang kerja seluler' : 'Navigasi utama seluler' }}" class="flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto py-4">
            <x-navigation :items="$items" variant="drawer" />
            @unless($workspace)
                @auth<x-navigation :items="[config('navigation.account')]" variant="drawer" />@endauth
            @endunless
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="drawer-link"><x-icon name="exit" /><span>Keluar</span></button>
                </form>
            @else
                <x-nav-link route="login" variant="drawer" icon="login" :current="request()->routeIs('login', 'login.store')">Masuk</x-nav-link>
                <x-nav-link route="register" variant="drawer" icon="user-plus" :current="request()->routeIs('register', 'register.store')">Daftar</x-nav-link>
            @endauth
        </nav>
        @auth
            <x-account-signature :user="auth()->user()" class="shrink-0 border-t border-line px-2 pt-4 pb-2" />
        @endauth
    </div>
</dialog>
