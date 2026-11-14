<x-layouts.guest title="Atur password baru" description="Gunakan password yang hanya kamu ketahui.">
    <form method="POST" action="{{ route('password.update', ['token' => $token], false) }}" class="space-y-6">
        @csrf
        <x-field name="password" :error="$errors->first('password')" label="Password baru" hint="Gunakan 10–128 karakter.">
            <x-input name="password" type="password" :invalid="$errors->has('password')" aria-describedby="password-hint password-error" autocomplete="new-password" minlength="10" maxlength="128" required autofocus />
        </x-field>
        <x-field name="password_confirmation" :error="$errors->first('password_confirmation')" label="Konfirmasi password baru">
            <x-input name="password_confirmation" type="password" :invalid="$errors->has('password_confirmation')" aria-describedby="password_confirmation-error" autocomplete="new-password" minlength="10" maxlength="128" required />
        </x-field>
        <x-button type="submit" class="w-full">Simpan password baru</x-button>
    </form>
    <p class="mt-6 text-sm leading-6 text-muted">Link hanya dapat digunakan sekali. Setelah berhasil, masuk kembali menggunakan password baru.</p>
</x-layouts.guest>
