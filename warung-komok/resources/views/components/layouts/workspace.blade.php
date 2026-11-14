@props(['title'])
@php
    $user = auth()->user();
    abort_unless($user && !$user->isLocked() && in_array($user->role, [App\UserRole::Staf, App\UserRole::Owner], true), 403);
    $items = $user->role === App\UserRole::Owner
        ? ['Statistik' => 'owner.statistics.index', 'Staf' => 'owner.staff.index', 'Audit log' => 'owner.audit.index', 'Pengaturan warung' => 'owner.settings.edit']
        : ['Pesanan' => 'staff.orders.index', 'Produk' => 'staff.products.index', 'Pelanggan' => 'staff.customers.index'];
    $items['Pengaturan akun'] = 'account.profile.edit';
@endphp
<x-layouts.document :title="$title">
    <div class="min-h-screen lg:grid lg:grid-cols-[240px_minmax(0,1fr)]">
        <aside class="hidden min-h-screen flex-col border-r border-line px-5 py-8 lg:flex">
            <x-brand />
            <p class="mt-3 pl-12 text-xs text-muted">{{ $user->role->label() }}</p>
            <nav aria-label="Navigasi ruang kerja" class="mt-12 flex flex-1 flex-col gap-2">
                @foreach($items as $label => $route)
                    <x-nav-link :route="$route" :current="$route === 'account.profile.edit' ? request()->routeIs('account.*') : request()->routeIs(Illuminate\Support\Str::beforeLast($route, '.').'.*')">{{ $label }}</x-nav-link>
                @endforeach
            </nav>
            <div class="mt-10 border-t border-line pt-5">
                <p class="truncate text-sm font-medium">{{ $user->full_name }}</p>
                <p class="mt-1 text-xs text-muted">{{ $user->role->label() }}</p>
                @if(Illuminate\Support\Facades\Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf<x-button variant="quiet" type="submit">Keluar</x-button></form>
                @endif
            </div>
        </aside>
        <div class="min-w-0">
            <header class="flex min-h-20 flex-wrap items-center justify-between gap-4 border-b border-line px-6 lg:px-12">
                <span class="text-sm text-muted">{{ $title }}</span>
                <details class="relative py-4 lg:hidden">
                    <summary class="rounded-lg px-3 py-2 text-sm font-medium">Menu</summary>
                    <nav aria-label="Navigasi ruang kerja seluler" class="absolute top-full right-0 z-20 flex w-60 flex-col gap-1 rounded-xl border border-line bg-white p-3 shadow-lg">
                        @foreach($items as $label => $route)
                            <x-nav-link :route="$route" :current="$route === 'account.profile.edit' ? request()->routeIs('account.*') : request()->routeIs(Illuminate\Support\Str::beforeLast($route, '.').'.*')">{{ $label }}</x-nav-link>
                        @endforeach
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-line pt-2">@csrf<x-button type="submit" variant="quiet">Keluar</x-button></form>
                    </nav>
                </details>
                <span class="hidden max-w-md truncate text-sm text-muted lg:block">{{ $user->full_name }}</span>
            </header>
            <main id="konten-utama" class="mx-auto max-w-6xl px-6 py-10 lg:px-12 lg:py-14">{{ $slot }}</main>
        </div>
    </div>
</x-layouts.document>
