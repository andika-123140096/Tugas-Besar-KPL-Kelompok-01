@props(['title', 'description' => null])
@php
    $accountUser = auth()->user();
    $breadcrumbs = [['label' => 'Pengaturan akun', 'url' => route('account.profile.edit')], ['label' => $title]];
@endphp
<x-dynamic-component :component="$accountUser->role === App\UserRole::Pembeli ? 'layouts.customer' : 'layouts.workspace'" :title="$title" :breadcrumbs="$breadcrumbs">
    <div class="max-w-3xl">
        <x-page-header :title="$title" :description="$description" />
        <nav aria-label="Pengaturan akun" class="mb-7 flex gap-6 overflow-x-auto border-b border-line">
            <x-nav-link route="account.profile.edit" variant="tab" :current="request()->routeIs('account.profile.*')">Profil</x-nav-link>
            <x-nav-link route="account.password.edit" variant="tab" :current="request()->routeIs('account.password.*')">Password</x-nav-link>
            <x-nav-link route="account.sessions.index" variant="tab" :current="request()->routeIs('account.sessions.*')">Sesi aktif</x-nav-link>
            @if($accountUser->role === App\UserRole::Pembeli)<x-nav-link route="account.address.edit" variant="tab" :current="request()->routeIs('account.address.*')">Alamat</x-nav-link>@endif
        </nav>
        <div class="max-w-2xl">
            @if(session('status'))<x-alert :title="session('status')" class="mb-6" />@endif
            {{ $slot }}
        </div>
    </div>
</x-dynamic-component>
