<x-layouts.workspace title="Buat akun staf">
    <x-page-header title="Buat akun staf" description="Staf akan menetapkan password sendiri melalui link setup." />
    <form method="POST" action="{{ route('owner.staff.store') }}" class="max-w-lg space-y-6">
        @csrf
        <x-field name="full_name" label="Nama lengkap">
            <x-input name="full_name" :value="old('full_name')" :invalid="$errors->has('full_name')" aria-describedby="full_name-error" autocomplete="off" maxlength="100" required />
        </x-field>
        <x-field name="username" label="Username" hint="3–30 karakter: huruf Latin, angka, titik, underscore, atau tanda minus.">
            <x-input name="username" :value="old('username')" :invalid="$errors->has('username')" aria-describedby="username-hint username-error" autocomplete="off" autocapitalize="none" spellcheck="false" minlength="3" maxlength="30" required />
        </x-field>
        <x-field name="phone" label="Nomor WhatsApp staf">
            <x-input name="phone" type="tel" :value="old('phone')" :invalid="$errors->has('phone')" aria-describedby="phone-error" autocomplete="off" maxlength="20" required />
        </x-field>
        <p class="text-sm leading-6 text-muted">Pastikan identitas staf dan kepemilikan nomor sebelum membuat akun. Akun belum aktif sampai staf memakai link setup.</p>
        <x-identity-confirmation />
        <div class="flex flex-wrap gap-3">
            <x-button type="submit">Buat akun dan link setup</x-button>
            <x-button variant="secondary" :href="route('owner.staff.index')">Batal</x-button>
        </div>
    </form>
</x-layouts.workspace>
