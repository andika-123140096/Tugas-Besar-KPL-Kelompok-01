<x-layouts.guest title="Masuk" description="Masuk untuk melanjutkan belanja di Warung Komok.">
    @if(session('status'))<x-alert :title="session('status')" class="mb-6" />@endif
    <form method="POST" action="{{ route('login.store') }}" class="space-y-6">
        @csrf
        <x-field name="username" label="Username">
            <x-input name="username" :value="old('username')" :invalid="$errors->has('username')" aria-describedby="username-error" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="30" required autofocus />
        </x-field>
        <x-field name="password" label="Password">
            <x-input name="password" type="password" :invalid="$errors->has('password')" aria-describedby="password-error" autocomplete="current-password" maxlength="128" required />
        </x-field>
        <x-button type="submit" class="w-full">Masuk</x-button>
    </form>
    <p class="mt-6 text-sm leading-6 text-muted">Untuk bantuan akun, hubungi pengelola Warung Komok.</p>
    <x-slot:footer>Belum punya akun? <a href="{{ route('register') }}" class="rounded-sm font-medium text-brand underline-offset-4 hover:underline">Daftar sebagai pelanggan</a></x-slot:footer>
</x-layouts.guest>
