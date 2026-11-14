<x-layouts.workspace :title="$staff ? 'Akun staf' : 'Akun pelanggan'">
    <x-page-header :title="$staff ? 'Akun staf' : 'Akun pelanggan'" :description="$staff ? 'Kelola akun staf dan bantu pemulihan aksesnya.' : 'Tinjau akun pelanggan dan kelola aksesnya.'">
        <x-slot:actions>@if($staff)<x-button :href="route('owner.staff.create')">Buat akun staf</x-button>@endif</x-slot:actions>
    </x-page-header>
    @if(session('status'))<x-alert :title="session('status')" class="mb-8" />@endif
    <form method="GET" action="{{ route($staff ? 'owner.staff.index' : 'staff.customers.index') }}" class="mb-8 grid items-end gap-4 sm:grid-cols-[minmax(0,1fr)_200px_auto]">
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
        <div class="hidden md:block">
            <x-table :caption="$staff ? 'Daftar akun staf' : 'Daftar akun pelanggan'">
                <x-slot:head><th scope="col" class="px-5 py-4 font-medium">Nama dan username</th><th scope="col" class="px-5 py-4 font-medium">Nomor telepon</th><th scope="col" class="px-5 py-4 font-medium">Status</th><th scope="col" class="px-5 py-4 font-medium">Akun</th></x-slot:head>
                @foreach($accounts as $account)
                    <tr><td class="max-w-sm break-words"><p class="font-medium">{{ $account->full_name }}</p><p class="mt-1 text-muted">{{ $account->username }}</p></td><td>{{ $account->phone }}</td><td>{{ $account->statusLabel() }}</td><td><a href="{{ route($staff ? 'owner.staff.show' : 'staff.customers.show', $account) }}" class="rounded-sm font-medium text-brand underline-offset-4 hover:underline">Lihat detail<span class="sr-only"> {{ $account->username }}</span></a></td></tr>
                @endforeach
            </x-table>
        </div>
        <ul class="divide-y divide-line border-y border-line md:hidden" aria-label="{{ $staff ? 'Daftar akun staf' : 'Daftar akun pelanggan' }}">
            @foreach($accounts as $account)
                <li class="space-y-3 py-5"><div><p class="break-words font-medium">{{ $account->full_name }}</p><p class="mt-1 break-words text-sm text-muted">{{ $account->username }}</p></div><p class="text-sm">{{ $account->phone }}</p><p class="text-sm text-muted">{{ $account->statusLabel() }}</p><a href="{{ route($staff ? 'owner.staff.show' : 'staff.customers.show', $account) }}" class="inline-flex min-h-11 items-center rounded-sm text-sm font-medium text-brand underline-offset-4 hover:underline">Lihat detail<span class="sr-only"> {{ $account->username }}</span></a></li>
            @endforeach
        </ul>
        <x-pagination :paginator="$accounts" />
    @endif
</x-layouts.workspace>
