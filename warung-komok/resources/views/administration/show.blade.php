@php($staff = $target->role === App\UserRole::Staf)
<x-layouts.workspace :title="$staff ? 'Detail staf' : 'Detail pelanggan'" :breadcrumbs="[['label' => $staff ? 'Staf' : 'Pelanggan', 'url' => route($staff ? 'owner.staff.index' : 'staff.customers.index')], ['label' => $target->username]]">
    <x-page-header :title="$staff ? 'Detail akun staf' : 'Detail akun pelanggan'" description="Tinjau identitas dan status sebelum melakukan tindakan pada akun ini." />
    <div class="max-w-2xl">
        @if(session('status'))<x-alert :title="session('status')" class="mb-8" />@endif
        <x-account-summary :target="$target" />
        <div class="mt-8 flex flex-wrap gap-3">
            @can('resetPassword', $target)<x-button :href="route($staff ? 'owner.staff.recovery.confirm' : 'staff.customers.recovery.confirm', $target)">Buat link password baru</x-button>@endcan
            @if($staff)
                <x-button variant="danger" :href="route('owner.staff.destroy.confirm', $target)">Hapus akun staf</x-button>
            @elseif($target->isLocked() && $target->lock_reason === App\AccountLockReason::Blocked)
                <x-button :href="route('staff.customers.unblock.confirm', $target)">Buka blokir</x-button>
            @else
                <x-button variant="danger" :href="route('staff.customers.block.confirm', $target)">Blokir akun</x-button>
            @endif
        </div>
        @if(!$staff && $target->lock_reason === App\AccountLockReason::Blocked)<p class="mt-5 text-sm leading-6 text-muted">Akun yang diblokir tidak dapat menerima link password baru.</p>@endif
        <div class="mt-8"><x-button variant="secondary" :href="route($staff ? 'owner.staff.index' : 'staff.customers.index')">Kembali ke daftar akun</x-button></div>
    </div>
</x-layouts.workspace>
