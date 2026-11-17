@php($staff = $target->role === App\UserRole::Staf)
<x-layouts.workspace :title="$staff ? 'Detail staf' : 'Detail pelanggan'">
    <x-page-header :title="$target->full_name" :description="'@'.$target->username">
        <x-slot:actions><x-account-status :user="$target" /></x-slot:actions>
    </x-page-header>

    @if(session('status'))<x-alert :title="session('status')" class="mb-6" />@endif
    <div class="grid max-w-5xl items-start gap-4 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)] lg:gap-6">
        <x-account-summary :target="$target" />
        <section aria-labelledby="account-actions-title" class="rounded-xl border border-line bg-surface p-4 sm:p-5">
            <h2 id="account-actions-title" class="text-xl font-bold tracking-[-.04em]">Kelola akses</h2>
            <div class="mt-4 grid justify-items-start gap-3">
                @can('resetPassword', $target)<x-button :href="route($staff ? 'owner.staff.recovery.confirm' : 'staff.customers.recovery.confirm', $target)">Buat link password baru</x-button>@endcan
                @if($staff)
                    <x-button variant="danger" :href="route('owner.staff.destroy.confirm', $target)">Hapus akun staf</x-button>
                @elseif($target->isLocked() && $target->lock_reason === App\AccountLockReason::Blocked)
                    <x-button :href="route('staff.customers.unblock.confirm', $target)">Buka blokir</x-button>
                @else
                    <x-button variant="danger" :href="route('staff.customers.block.confirm', $target)">Blokir akun</x-button>
                @endif
            </div>
            @if(!$staff && $target->lock_reason === App\AccountLockReason::Blocked)<p class="mt-4 text-sm leading-6 text-muted">Akun yang diblokir tidak dapat menerima link password baru.</p>@endif
        </section>
    </div>
</x-layouts.workspace>
