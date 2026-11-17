@props(['title', 'description' => null])
@php
    $accountUser = auth()->user();
@endphp
<x-dynamic-component :component="$accountUser->role === App\UserRole::Pembeli ? 'layouts.customer' : 'layouts.workspace'" :title="$title">
    <x-page-header title="Pengaturan akun" :divider="false" :compact="true" />
    <nav aria-label="Pengaturan akun" class="mb-6 flex gap-5 overflow-x-auto border-b border-line">
        <x-nav-link route="account.profile.edit" variant="tab" :current="request()->routeIs('account.profile.*')">Profil</x-nav-link>
        <x-nav-link route="account.password.edit" variant="tab" :current="request()->routeIs('account.password.*')">Password</x-nav-link>
        <x-nav-link route="account.sessions.index" variant="tab" :current="request()->routeIs('account.sessions.*')">Sesi aktif</x-nav-link>
        @if($accountUser->role === App\UserRole::Pembeli)<x-nav-link route="account.address.edit" variant="tab" :current="request()->routeIs('account.address.*')">Alamat pengiriman</x-nav-link>@endif
    </nav>
    <section aria-labelledby="account-section-title" class="grid max-w-5xl items-start gap-5 md:grid-cols-[minmax(10rem,1fr)_minmax(0,2.1fr)] md:gap-8">
        <div>
            <h2 id="account-section-title" class="text-xl leading-tight font-bold tracking-[-.04em]">{{ $title }}</h2>
            @if($description)<p class="mt-2 max-w-[36ch] text-sm leading-6 text-muted">{{ $description }}</p>@endif
        </div>
        <div class="min-w-0">
            @if(session('status'))<x-alert :title="session('status')" class="mb-6" />@endif
            {{ $slot }}
        </div>
    </section>
</x-dynamic-component>
