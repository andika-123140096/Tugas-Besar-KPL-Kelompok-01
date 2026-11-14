<x-layouts.workspace :title="$staff ? 'Akun staf' : 'Akun pelanggan'">
    <x-page-header :title="$staff ? 'Akun staf' : 'Akun pelanggan'" description="Cari username lengkap untuk membantu pemilik mengatur ulang password.">
        <x-slot:actions>@if($staff)<x-button :href="route('owner.staff.create')">Buat akun staf</x-button>@endif</x-slot:actions>
    </x-page-header>
    <div class="max-w-2xl">
        <form method="GET" action="{{ route($staff ? 'owner.staff.index' : 'staff.customers.index') }}" class="mb-10 flex flex-wrap items-end gap-3">
            <x-field name="username" label="Username" class="min-w-0 flex-1">
                <x-input name="username" :value="request('username')" :invalid="$errors->has('username')" aria-describedby="username-error" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="30" required />
            </x-field>
            <x-button type="submit">Cari akun</x-button>
        </form>
        @if($target)
            <section class="border-y border-line py-6" aria-label="Hasil pencarian akun">
                <h2 class="text-xl font-semibold">{{ $target->full_name }}</h2>
                <dl class="mt-6 grid gap-5 text-sm sm:grid-cols-2">
                    <div><dt class="text-muted">Username</dt><dd class="mt-2 font-medium">{{ $target->username }}</dd></div>
                    <div><dt class="text-muted">Nomor telepon</dt><dd class="mt-2 font-medium">{{ $target->phone }}</dd></div>
                    <div><dt class="text-muted">Status akun</dt><dd class="mt-2 font-medium">{{ $target->isLocked() ? ($target->lock_reason === App\AccountLockReason::Blocked ? 'Diblokir' : 'Menunggu password baru') : 'Aktif' }}</dd></div>
                </dl>
                <div class="mt-6"><x-button variant="secondary" :href="route($staff ? 'owner.staff.recovery.confirm' : 'staff.customers.recovery.confirm', $target)">Periksa pemulihan akun</x-button></div>
            </section>
        @elseif($searched)
            <p role="status" class="border-y border-line py-6 text-sm text-muted">Akun {{ $staff ? 'staf' : 'pelanggan' }} dengan username tersebut tidak ditemukan. Periksa kembali username lengkapnya.</p>
        @else
            <p class="text-sm leading-6 text-muted">Gunakan username yang diberikan pemilik akun. Pencarian tidak membedakan huruf besar dan kecil.</p>
        @endif
    </div>
</x-layouts.workspace>
