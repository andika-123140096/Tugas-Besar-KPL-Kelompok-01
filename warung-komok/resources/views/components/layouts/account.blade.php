@props(['title', 'description' => null])
@php($accountUser = auth()->user())
<x-dynamic-component :component="$accountUser->role === App\UserRole::Pembeli ? 'layouts.customer' : 'layouts.workspace'" title="Pengaturan akun">
    <x-page-header :title="$title" :description="$description" />
    <div class="max-w-2xl">
        <nav aria-label="Pengaturan akun" class="mb-8 flex flex-wrap gap-2 border-b border-line pb-5">
            <x-nav-link route="account.profile.edit" :current="request()->routeIs('account.profile.*')">Profil</x-nav-link>
            <x-nav-link route="account.password.edit" :current="request()->routeIs('account.password.*')">Password</x-nav-link>
            <x-nav-link route="account.sessions.index" :current="request()->routeIs('account.sessions.*')">Sesi aktif</x-nav-link>
            @if($accountUser->role === App\UserRole::Pembeli)<x-nav-link route="account.address.edit" :current="request()->routeIs('account.address.*')">Alamat</x-nav-link>@endif
        </nav>
        @if(session('status'))<x-alert :title="session('status')" class="mb-8" />@endif
        {{ $slot }}
    </div>
</x-dynamic-component>
