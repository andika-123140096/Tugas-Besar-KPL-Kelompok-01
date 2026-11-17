<x-layouts.workspace :title="$staff ? 'Akun staf' : 'Akun pelanggan'">
    <x-page-header :title="$staff ? 'Akun staf' : 'Akun pelanggan'" :description="$staff ? 'Kelola akun staf dan bantu pemulihan aksesnya.' : 'Tinjau akun pelanggan dan kelola aksesnya.'">
        <x-slot:actions>@if($staff)<x-button :href="route('owner.staff.create')"><x-icon name="plus" class="size-4" />Buat akun staf</x-button>@endif</x-slot:actions>
    </x-page-header>
    @if(session('status'))<x-alert :title="session('status')" class="mb-8" />@endif
    <form method="GET" action="{{ route($staff ? 'owner.staff.index' : 'staff.customers.index') }}" class="mb-6 grid items-end gap-4 rounded-xl border border-line bg-surface p-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_auto]">
        <x-field name="q" label="Cari nama atau username">
            <x-input name="q" :value="request('q')" :invalid="$errors->has('q')" aria-describedby="q-error" autocomplete="off" maxlength="100" />
        </x-field>
        <x-field name="status" label="Status akun">
            <x-select name="status" :invalid="$errors->has('status')" aria-describedby="status-error">
                <option value="">Semua status</option>
                @foreach(['active' => 'Aktif', 'reset' => 'Menunggu password baru', 'blocked' => 'Diblokir'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach
            </x-select>
        </x-field>
        <div class="flex items-center gap-3"><x-button type="submit">Cari akun</x-button>@if(request()->filled('q') || request()->filled('status') || request()->filled('username'))<a href="{{ route($staff ? 'owner.staff.index' : 'staff.customers.index') }}" class="rounded-sm text-sm text-muted underline underline-offset-4">Reset filter</a>@endif</div>
    </form>
    @if($errors->has('page') || $errors->has('username'))<x-alert :error="true" :title="$errors->first()" class="mb-6" />@endif
    @if($accounts->isEmpty())
        <p role="status" class="border-y border-line py-10 text-sm leading-6 text-muted">Akun tidak ditemukan. Periksa pencarian atau status yang dipilih.</p>
    @else
        <p class="mb-4 text-sm text-muted">Menampilkan {{ $accounts->firstItem() }}–{{ $accounts->lastItem() }} dari {{ $accounts->total() }} akun</p>
        <div class="hidden lg:block">
            <x-table :caption="$staff ? 'Daftar akun staf' : 'Daftar akun pelanggan'">
                <x-slot:head><th scope="col" class="px-4 py-3 font-medium">Nama dan username</th><th scope="col" class="px-4 py-3 font-medium">Nomor telepon</th><th scope="col" class="px-4 py-3 font-medium">Status</th><th scope="col" class="px-4 py-3 font-medium">Akun</th></x-slot:head>
                @foreach($accounts as $account)
                    <tr><td class="max-w-sm wrap-anywhere"><p class="font-medium">{{ $account->full_name }}</p><p class="mt-1 text-muted">{{ $account->username }}</p></td><td>{{ $account->phone }}</td><td><x-account-status :user="$account" /></td><td><a href="{{ route($staff ? 'owner.staff.show' : 'staff.customers.show', $account) }}" class="rounded-sm font-medium text-brand underline-offset-4 hover:underline">Lihat detail<span class="sr-only"> {{ $account->username }}</span></a></td></tr>
                @endforeach
            </x-table>
        </div>
        <ul class="grid gap-2 lg:hidden" aria-label="{{ $staff ? 'Daftar akun staf' : 'Daftar akun pelanggan' }}">
            @foreach($accounts as $account)
                <li class="rounded-xl border border-line p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0"><p class="text-sm font-semibold wrap-anywhere">{{ $account->full_name }}</p><p class="mt-1 text-xs text-muted wrap-anywhere">{{ $account->username }}</p></div>
                        <div class="max-w-32 shrink-0"><x-account-status :user="$account" /></div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 text-sm">
                        <p class="text-muted"><span class="sr-only">Nomor telepon </span>{{ $account->phone }}</p>
                        <a href="{{ route($staff ? 'owner.staff.show' : 'staff.customers.show', $account) }}" class="inline-flex min-h-11 items-center gap-1 rounded-sm font-medium text-brand underline-offset-4 hover:underline">Lihat detail<span class="sr-only"> {{ $account->username }}</span><x-icon name="chevron" class="size-3.5" /></a>
                    </div>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$accounts" />
    @endif
</x-layouts.workspace>
