<x-layouts.workspace title="Pemulihan akun" :breadcrumbs="[['label' => auth()->user()->role === App\UserRole::Owner ? 'Staf' : 'Pelanggan', 'url' => route(auth()->user()->role === App\UserRole::Owner ? 'owner.staff.index' : 'staff.customers.index')], ['label' => $target->username, 'url' => route(auth()->user()->role === App\UserRole::Owner ? 'owner.staff.show' : 'staff.customers.show', $target)], ['label' => 'Link password baru']]">
    <x-page-header title="Buat link password baru" description="Pastikan link diterima langsung oleh pemilik akun yang benar." />
    <div class="max-w-2xl">
        <dl class="mb-8 grid gap-5 border-y border-line py-6 text-sm sm:grid-cols-2">
            <div><dt class="text-muted">Nama pemilik</dt><dd class="mt-2 font-medium">{{ $target->full_name }}</dd></div>
            <div><dt class="text-muted">Username</dt><dd class="mt-2 font-medium">{{ $target->username }}</dd></div>
            <div><dt class="text-muted">Nomor tujuan WhatsApp</dt><dd class="mt-2 font-medium">{{ $target->phone }}</dd></div>
        </dl>
        @can('resetPassword', $target)
            <p class="mb-6 text-sm leading-6 text-muted">Nomor pada profil saja bukan bukti identitas. Jika identitas atau kepemilikan nomor belum dapat dipastikan, jangan buat atau serahkan link.</p>
            <p class="mb-8 text-sm leading-6 text-muted">Pembuatan link akan mengeluarkan akun ini dari semua perangkat dan membatalkan link lama. Akun menunggu password baru sampai link digunakan.</p>
            <form method="POST" action="{{ route(auth()->user()->role === App\UserRole::Owner ? 'owner.staff.recovery.issue' : 'staff.customers.recovery.issue', $target) }}" class="space-y-8">
                @csrf <input type="hidden" name="confirmed_phone" value="{{ $target->phone }}"><x-identity-confirmation />
                <x-button type="submit">Buat link password baru</x-button>
            </form>
        @else
            <x-alert :error="true" title="Akun diblokir">Link password tidak dapat dibuat untuk akun yang sedang diblokir.</x-alert>
        @endcan
    </div>
</x-layouts.workspace>
