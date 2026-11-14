<x-layouts.workspace title="Buka blokir pelanggan" :breadcrumbs="[['label' => 'Pelanggan', 'url' => route('staff.customers.index')], ['label' => $target->username, 'url' => route('staff.customers.show', $target)], ['label' => 'Buka blokir']]">
    <x-page-header title="Buka blokir akun pelanggan" description="Pemilik dapat masuk kembali menggunakan password yang ada." />
    <div class="max-w-2xl">
        <x-account-summary :target="$target" />
        @if($errors->has('action'))<x-alert :error="true" :title="$errors->first('action')" class="mt-8" />@endif
        @if($target->isLocked() && $target->lock_reason === App\AccountLockReason::Blocked)
            <p class="mt-8 text-sm leading-6 text-muted">Sesi dan link lama tetap tidak berlaku. Pemilik harus masuk kembali setelah blokir dibuka.</p>
            <form method="POST" action="{{ route('staff.customers.unblock', $target) }}" class="mt-8 flex flex-wrap gap-3">@csrf<x-button type="submit">Buka blokir akun</x-button><x-button variant="secondary" :href="route('staff.customers.show', $target)">Batal</x-button></form>
        @else
            <p class="mt-8 text-sm text-muted">Akun ini tidak sedang diblokir.</p><div class="mt-6"><x-button variant="secondary" :href="route('staff.customers.show', $target)">Kembali ke akun</x-button></div>
        @endif
    </div>
</x-layouts.workspace>
