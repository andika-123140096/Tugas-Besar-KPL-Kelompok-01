@props(['title'])
@php
    $user = auth()->user();
    abort_unless($user && !$user->isLocked() && in_array($user->role, [App\UserRole::Staf, App\UserRole::Owner], true), 403);
    $items = [...config('navigation.'.$user->role->value), config('navigation.account')];
@endphp
<x-layouts.document :title="$title">
    <div class="min-h-dvh lg:grid lg:grid-cols-[224px_minmax(0,1fr)]">
        <aside id="workspace-sidebar" class="sticky top-0 hidden h-dvh min-w-0 flex-col border-r border-line bg-paper p-3 lg:flex">
            <p class="flex h-12 shrink-0 items-center px-2 text-lg font-bold tracking-tight">Warung Komok</p>
            <nav aria-label="Navigasi ruang kerja" class="mt-6 flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto">
                <x-navigation :items="$items" variant="workspace" />
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-11 w-full items-center gap-2.5 rounded-lg px-3 text-sm font-semibold text-muted hover:bg-white hover:text-ink focus-visible:-outline-offset-2">
                        <x-icon name="exit" /><span>Keluar</span>
                    </button>
                </form>
            </nav>
            <x-account-signature :user="$user" class="mt-3 shrink-0 border-t border-line px-2 pt-4 pb-2" />
        </aside>
        <div class="min-w-0">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-line bg-white px-4 sm:px-8 lg:hidden">
                <x-brand />
                <x-button variant="quiet" :icon-only="true" aria-label="Buka menu" aria-controls="mobile-navigation" aria-expanded="false" data-dialog-open="mobile-navigation" data-navigation-open hidden><x-icon name="menu" /></x-button>
            </header>
            <noscript><nav aria-label="Navigasi tanpa JavaScript" class="flex flex-wrap gap-2 border-b border-line p-4 lg:hidden"><x-navigation :items="$items" variant="navbar" /><form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="quiet">Keluar</x-button></form></nav></noscript>
            <main id="konten-utama" class="mx-auto max-w-7xl px-4 pt-7 pb-12 sm:px-8 lg:pt-9">
                {{ $slot }}
            </main>
        </div>
        <x-navigation-drawer :items="$items" :workspace="true" />
    </div>
</x-layouts.document>
