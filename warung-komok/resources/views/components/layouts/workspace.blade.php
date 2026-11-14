@props(['title', 'breadcrumbs' => null])
@php
    $user = auth()->user();
    abort_unless($user && !$user->isLocked() && in_array($user->role, [App\UserRole::Staf, App\UserRole::Owner], true), 403);
    $items = [...config('navigation.'.$user->role->value), config('navigation.account')];
    $breadcrumbs ??= [['label' => $title]];
@endphp
<x-layouts.document :title="$title">
    <div class="group/workspace min-h-screen lg:grid lg:grid-cols-[248px_minmax(0,1fr)] lg:data-[collapsed=true]:grid-cols-[72px_minmax(0,1fr)]" data-workspace data-collapsed="false">
        <aside id="workspace-sidebar" class="sticky top-0 hidden h-dvh min-w-0 flex-col border-r border-line bg-white lg:flex">
            <div class="flex h-16 shrink-0 items-center border-b border-line px-5">
                <x-brand :collapsible="true" />
            </div>
            <div class="px-6 pt-6 pb-3 group-data-[collapsed=true]/workspace:sr-only"><p class="text-xs font-medium text-muted">{{ $user->role->label() }}</p></div>
            <nav aria-label="Navigasi ruang kerja" class="flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto px-3 py-2 group-data-[collapsed=true]/workspace:pt-6">
                <x-navigation :items="$items" :collapsible="true" />
            </nav>
            <div class="shrink-0 border-t border-line p-3">
                <div class="px-3 pt-2 pb-3 group-data-[collapsed=true]/workspace:hidden">
                    <p class="truncate text-sm font-semibold">{{ $user->full_name }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" data-nav-tooltip="Keluar" class="flex min-h-11 w-full items-center gap-3 rounded-md px-3 text-sm font-medium text-muted hover:bg-surface hover:text-ink">
                        <x-icon name="exit" /><span class="group-data-[collapsed=true]/workspace:sr-only">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>
        <div class="min-w-0">
            <header class="sticky top-0 z-20 flex h-14 items-center justify-between gap-3 border-b border-line bg-white px-4 sm:px-6 lg:h-16 lg:justify-start lg:px-8">
                <div class="lg:hidden"><x-brand /></div>
                <x-button variant="quiet" :icon-only="true" class="max-lg:hidden" aria-label="Ciutkan sidebar" aria-controls="workspace-sidebar" aria-expanded="true" data-sidebar-toggle hidden><x-icon name="panel" /></x-button>
                <x-breadcrumbs :items="$breadcrumbs" class="hidden flex-1 lg:block" />
                <span class="ml-auto hidden max-w-48 truncate text-xs text-muted lg:block">{{ $user->full_name }}</span>
                <x-button variant="quiet" :icon-only="true" class="lg:hidden" aria-label="Buka menu" aria-controls="mobile-navigation" aria-expanded="false" data-dialog-open="mobile-navigation" data-navigation-open hidden><x-icon name="menu" /></x-button>
            </header>
            <noscript><nav aria-label="Navigasi tanpa JavaScript" class="flex flex-wrap gap-2 border-b border-line p-4 lg:hidden"><x-navigation :items="$items" variant="navbar" /><form method="POST" action="{{ route('logout') }}">@csrf<x-button type="submit" variant="quiet">Keluar</x-button></form></nav></noscript>
            <main id="konten-utama" class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                @if(count($breadcrumbs) > 1)<x-breadcrumbs :items="$breadcrumbs" class="-mt-4 mb-4 lg:hidden" />@endif
                {{ $slot }}
            </main>
        </div>
        <x-navigation-drawer :items="$items" :workspace="true" />
    </div>
</x-layouts.document>
