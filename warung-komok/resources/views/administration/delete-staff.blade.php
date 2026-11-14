<x-layouts.workspace title="Hapus akun staf" :breadcrumbs="[['label' => 'Staf', 'url' => route('owner.staff.index')], ['label' => $target->username, 'url' => route('owner.staff.show', $target)], ['label' => 'Hapus akun']]">
    <x-page-header title="Hapus akun staf" description="Penghapusan bersifat permanen. Staf tidak dapat masuk kembali dengan akun ini." />
    <div class="max-w-2xl">
        <x-account-summary :target="$target" />
        <p class="mt-8 text-sm leading-6 text-muted">Sesi dan link password milik staf akan dihapus. Riwayat audit tetap tersimpan. Link akun lain yang dibuat staf ini tetap mengikuti masa berlakunya.</p>
        <form method="POST" action="{{ route('owner.staff.destroy', $target) }}" class="mt-8 space-y-6">
            @csrf @method('DELETE')
            <x-field name="confirmation_username" label="Ketik username untuk menghapus" :hint="'Masukkan persis: '.$target->username">
                <x-input name="confirmation_username" :value="old('confirmation_username')" :invalid="$errors->has('confirmation_username')" aria-describedby="confirmation_username-hint confirmation_username-error" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="30" required />
            </x-field>
            <div class="flex flex-wrap gap-3"><x-button type="submit" variant="danger">Hapus akun staf</x-button><x-button variant="secondary" :href="route('owner.staff.show', $target)">Batal</x-button></div>
        </form>
    </div>
</x-layouts.workspace>
