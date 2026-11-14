<x-dynamic-component :component="$user->role === App\UserRole::Pembeli ? 'layouts.customer' : 'layouts.workspace'" title="Pengaturan akun">
    <x-page-header title="Profil" description="Data akun yang kamu gunakan di Warung Komok." />
    <div class="max-w-2xl">
        <nav aria-label="Pengaturan akun" class="mb-8 flex flex-wrap gap-2 border-b border-line pb-5">
            <x-nav-link route="account.profile.edit" :current="true">Profil</x-nav-link>
            <x-nav-link route="account.password.edit">Password</x-nav-link>
            <x-nav-link route="account.sessions.index">Sesi aktif</x-nav-link>
            @if($user->role === App\UserRole::Pembeli)<x-nav-link route="account.address.edit">Alamat</x-nav-link>@endif
        </nav>
        <dl class="divide-y divide-line text-sm">
            @foreach(['Nama lengkap' => $user->full_name, 'Username' => $user->username, 'Nomor telepon' => $user->phone, 'Jenis akun' => $user->role->label()] as $label => $value)
                <div class="grid gap-2 py-5 sm:grid-cols-[160px_minmax(0,1fr)]"><dt class="text-muted">{{ $label }}</dt><dd class="break-words font-medium">{{ $value }}</dd></div>
            @endforeach
        </dl>
    </div>
</x-dynamic-component>
