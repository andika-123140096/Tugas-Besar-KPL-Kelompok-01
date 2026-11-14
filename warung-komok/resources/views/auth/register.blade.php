<x-layouts.guest title="Buat akun" description="Daftar sebagai pelanggan Warung Komok.">
    <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
        @csrf
        <x-field name="full_name" label="Nama lengkap">
            <x-input name="full_name" :value="old('full_name')" :invalid="$errors->has('full_name')" aria-describedby="full_name-error" autocomplete="name" maxlength="100" required autofocus />
        </x-field>
        <x-field name="username" label="Username" hint="3–30 karakter: huruf Latin, angka, titik, underscore, atau tanda minus.">
            <x-input name="username" :value="old('username')" :invalid="$errors->has('username')" aria-describedby="username-hint username-error" autocomplete="username" autocapitalize="none" spellcheck="false" minlength="3" maxlength="30" required />
        </x-field>
        <x-field name="phone" label="Nomor telepon">
            <x-input name="phone" type="tel" :value="old('phone')" :invalid="$errors->has('phone')" aria-describedby="phone-error" autocomplete="tel" inputmode="tel" maxlength="20" required />
        </x-field>
        <x-field name="password" label="Password" hint="Gunakan 10–128 karakter.">
            <x-input name="password" type="password" :invalid="$errors->has('password')" aria-describedby="password-hint password-error" autocomplete="new-password" minlength="10" maxlength="128" required />
        </x-field>
        <x-field name="password_confirmation" label="Konfirmasi password">
            <x-input name="password_confirmation" type="password" :invalid="$errors->has('password_confirmation')" aria-describedby="password_confirmation-error" autocomplete="new-password" minlength="10" maxlength="128" required />
        </x-field>
        <x-button type="submit" class="w-full">Buat akun</x-button>
    </form>
    <x-slot:footer>Sudah punya akun? <a href="{{ route('login') }}" class="rounded-sm font-medium text-brand underline-offset-4 hover:underline">Masuk</a></x-slot:footer>
</x-layouts.guest>
