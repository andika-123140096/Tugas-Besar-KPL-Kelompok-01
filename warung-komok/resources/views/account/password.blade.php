<x-layouts.account title="Password" description="Gunakan password yang hanya kamu ketahui.">
    <p id="password-consequence" class="mb-6 max-w-lg rounded-xl border-l-4 border-brand bg-brand-soft p-4 text-sm leading-6 text-ink">Setelah password diganti, semua perangkat akan keluar dari akun ini, termasuk perangkat yang sedang kamu gunakan.</p>
    <form method="POST" action="{{ route('account.password.update') }}" class="max-w-lg space-y-6" aria-describedby="password-consequence">
        @csrf @method('PUT')
        <x-field name="current_password" label="Password saat ini">
            <x-input name="current_password" type="password" :invalid="$errors->has('current_password')" aria-describedby="current_password-error" autocomplete="current-password" maxlength="128" required />
        </x-field>
        <x-field name="password" label="Password baru" hint="Gunakan 10–128 karakter.">
            <x-input name="password" type="password" :invalid="$errors->has('password')" aria-describedby="password-hint password-error" autocomplete="new-password" minlength="10" maxlength="128" required />
        </x-field>
        <x-field name="password_confirmation" label="Konfirmasi password baru">
            <x-input name="password_confirmation" type="password" :invalid="$errors->has('password_confirmation')" aria-describedby="password_confirmation-error" autocomplete="new-password" minlength="10" maxlength="128" required />
        </x-field>
        <x-button type="submit">Ganti password dan keluar</x-button>
    </form>
</x-layouts.account>
