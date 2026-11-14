<x-layouts.guest title="Halaman kedaluwarsa" description="Muat ulang formulir sebelum mengirimkannya kembali.">
    <x-button :href="auth()->check() ? route('account.profile.edit') : (request()->routeIs('register.store') ? route('register') : route('login'))">Buka kembali</x-button>
</x-layouts.guest>
