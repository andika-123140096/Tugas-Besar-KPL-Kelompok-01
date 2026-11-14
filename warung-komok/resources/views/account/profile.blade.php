<x-layouts.account title="Profil" description="Perbarui nama dan nomor telepon akunmu.">
    <dl class="mb-6 grid gap-4 rounded-lg bg-surface p-4 text-sm sm:grid-cols-2">
        <div><dt class="text-muted">Username</dt><dd class="mt-2 wrap-anywhere font-medium">{{ $user->username }}</dd></div>
        <div><dt class="text-muted">Jenis akun</dt><dd class="mt-2 font-medium">{{ $user->role->label() }}</dd></div>
    </dl>
    <form method="POST" action="{{ route('account.profile.update') }}" class="max-w-lg space-y-6">
        @csrf @method('PATCH')
        <x-field name="full_name" label="Nama lengkap">
            <x-input name="full_name" :value="old('full_name', $user->full_name)" :invalid="$errors->has('full_name')" aria-describedby="full_name-error" autocomplete="name" maxlength="100" required />
        </x-field>
        <x-field name="phone" label="Nomor telepon">
            <x-input name="phone" type="tel" :value="old('phone', $user->phone)" :invalid="$errors->has('phone')" aria-describedby="phone-error" autocomplete="tel" maxlength="20" required />
        </x-field>
        <x-button type="submit">Simpan profil</x-button>
    </form>
</x-layouts.account>
