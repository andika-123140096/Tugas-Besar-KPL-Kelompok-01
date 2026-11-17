<x-layouts.guest title="Akses tidak diizinkan" description="Akunmu tidak memiliki akses ke halaman atau tindakan ini.">
    <x-button :href="auth()->check() ? route('account.profile.edit') : route('home')">{{ auth()->check() ? 'Buka pengaturan akun' : 'Buka katalog' }}</x-button>
</x-layouts.guest>
