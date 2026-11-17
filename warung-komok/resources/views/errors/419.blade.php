<x-layouts.guest title="Halaman kedaluwarsa" description="Muat ulang formulir sebelum mengirimkannya kembali.">
    <x-button :href="auth()->check() ? route('account.profile.edit') : (request()->routeIs('register.store') ? route('register') : route('login'))">{{ auth()->check() ? 'Buka pengaturan akun' : (request()->routeIs('register.store') ? 'Buka pendaftaran' : 'Buka halaman masuk') }}</x-button>
</x-layouts.guest>
