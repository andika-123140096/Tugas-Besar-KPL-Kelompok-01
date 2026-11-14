@props(['items', 'workspace' => false])
<dialog id="mobile-navigation" aria-labelledby="mobile-navigation-title" class="fixed inset-y-0 left-0 m-0 h-dvh max-h-dvh w-[min(320px,calc(100%-2rem))] max-w-none border-0 border-r border-line bg-white p-0 text-ink shadow-xl backdrop:bg-black/30" data-navigation-drawer>
    <div class="flex h-full flex-col">
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-line px-4">
            <h2 id="mobile-navigation-title" class="sr-only">Menu navigasi</h2>
            <x-brand />
            <form method="dialog"><x-button variant="quiet" type="submit" :icon-only="true" autofocus aria-label="Tutup menu"><x-icon name="close" /></x-button></form>
        </div>
        <nav aria-label="{{ $workspace ? 'Navigasi ruang kerja seluler' : 'Navigasi utama seluler' }}" class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-5">
            <x-navigation :items="$items" />
            @unless($workspace)
                @auth<x-navigation :items="[config('navigation.account')]" />@endauth
            @endunless
        </nav>
        <div class="shrink-0 border-t border-line p-4">
            @auth
                <p class="truncate text-sm font-semibold">{{ auth()->user()->full_name }}</p>
                <p class="mt-1 text-xs text-muted">{{ auth()->user()->role->label() }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<x-button variant="secondary" type="submit" class="w-full justify-start"><x-icon name="exit" />Keluar</x-button></form>
            @else
                <div class="grid gap-2"><x-button :href="route('login')" variant="secondary">Masuk</x-button><x-button :href="route('register')">Daftar</x-button></div>
            @endauth
        </div>
    </div>
</dialog>
