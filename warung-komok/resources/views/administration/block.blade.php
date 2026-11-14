<x-layouts.workspace title="Blokir pelanggan" :breadcrumbs="[['label' => 'Pelanggan', 'url' => route('staff.customers.index')], ['label' => $target->username, 'url' => route('staff.customers.show', $target)], ['label' => 'Blokir akun']]">
    <x-page-header title="Blokir akun pelanggan" description="Akun yang diblokir tidak dapat masuk atau memakai link reset lama." />
    <div class="max-w-2xl">
        <x-account-summary :target="$target" />
        @if($target->isLocked() && $target->lock_reason === App\AccountLockReason::Blocked)
            <p class="mt-8 text-sm text-muted">Akun ini sudah diblokir.</p>
        @else
            @if($errors->has('action'))<x-alert :error="true" :title="$errors->first('action')" class="mt-8" />@endif
            <form method="POST" action="{{ route('staff.customers.block', $target) }}" class="mt-8 space-y-6">
                @csrf
                <x-field name="reason" label="Alasan blokir" hint="Jelaskan alasan dengan singkat, maksimal 255 karakter.">
                    <x-textarea name="reason" :invalid="$errors->has('reason')" aria-describedby="reason-hint reason-error" maxlength="255" required>{{ is_string(old('reason')) ? old('reason') : '' }}</x-textarea>
                </x-field>
                <p class="text-sm leading-6 text-muted">Semua perangkat akun ini akan keluar dan link reset yang belum dipakai dibatalkan. Pesanan pelanggan tetap diproses seperti biasa.</p>
                <div class="flex flex-wrap gap-3"><x-button type="submit">Blokir akun</x-button><x-button variant="secondary" :href="route('staff.customers.show', $target)">Batal</x-button></div>
            </form>
        @endif
    </div>
</x-layouts.workspace>
