<x-layouts.workspace title="Audit log">
    <x-page-header title="Audit log" description="Telusuri aktivitas akun dan perubahan penting di warung." />

    <form method="GET" action="{{ route('owner.audit.index') }}" class="mb-8 border-b border-line pb-8">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-field name="actor" label="Username pelaku">
                <x-input name="actor" :value="old('actor', $filters['actor'] ?? '')" :invalid="$errors->has('actor')" maxlength="30" autocomplete="off" aria-describedby="actor-error" />
            </x-field>
            <x-field name="action" label="Aksi">
                <x-select name="action" :invalid="$errors->has('action')" aria-describedby="action-error">
                    <option value="">Semua aksi</option>
                    @foreach($actions as $action)<option value="{{ $action->value }}" @selected(old('action', $filters['action'] ?? '') === $action->value)>{{ $action->label() }}</option>@endforeach
                </x-select>
            </x-field>
            <x-field name="from" label="Tanggal awal (WIB)">
                <x-input name="from" type="date" :value="old('from', $filters['from'] ?? '')" :invalid="$errors->has('from')" min="1000-01-01" max="9999-12-31" aria-describedby="from-error" />
            </x-field>
            <x-field name="until" label="Tanggal akhir (WIB)">
                <x-input name="until" type="date" :value="old('until', $filters['until'] ?? '')" :invalid="$errors->has('until')" min="1000-01-01" max="9999-12-31" aria-describedby="until-error" />
            </x-field>
        </div>
        <div class="mt-5 flex flex-wrap items-center gap-4">
            <x-button type="submit">Terapkan filter</x-button>
            @if($hasFilters)<a href="{{ route('owner.audit.index') }}" class="inline-flex min-h-11 items-center rounded-sm text-sm text-muted underline underline-offset-4">Reset filter</a>@endif
        </div>
        @if($errors->has('page'))<x-alert :error="true" :title="$errors->first('page')" class="mt-5" />@endif
    </form>

    @if($events->isEmpty())
        <div role="status" class="border-b border-line py-10">
            <p class="font-medium">{{ $hasFilters ? 'Tidak ada peristiwa yang cocok.' : 'Belum ada aktivitas tercatat.' }}</p>
            <p class="mt-2 max-w-lg text-sm leading-6 text-muted">{{ $hasFilters ? 'Periksa username, aksi, atau rentang tanggal yang dipilih.' : 'Aksi penting pada akun dan pengaturan warung akan muncul di sini.' }}</p>
        </div>
    @else
        <p class="mb-4 text-sm text-muted">Menampilkan {{ $events->firstItem() }}–{{ $events->lastItem() }} dari {{ $events->total() }} peristiwa</p>
        <div class="hidden lg:block">
            <x-table caption="Daftar peristiwa audit">
                <x-slot:head>
                    <th scope="col" class="px-5 py-4 font-medium">Waktu (WIB)</th>
                    <th scope="col" class="px-5 py-4 font-medium">Pelaku</th>
                    <th scope="col" class="px-5 py-4 font-medium">Aktivitas dan sasaran</th>
                    <th scope="col" class="px-5 py-4 font-medium">Rincian</th>
                </x-slot:head>
                @foreach($events as $event)
                    <tr>
                        <td class="whitespace-nowrap"><time datetime="{{ $event['time_iso'] }}">{{ $event['time'] }}</time></td>
                        <td class="max-w-48 break-words"><p class="font-medium">{{ $event['actor_username'] }}</p><p class="mt-1 text-muted">{{ $event['actor_role'] }}</p></td>
                        <td class="max-w-sm break-words"><p class="font-medium">{{ $event['action'] }}</p><p class="mt-1 text-muted">{{ $event['target_label'] ?? 'Tanpa sasaran khusus' }}</p></td>
                        <td><a href="{{ route('owner.audit.show', $event['id']) }}" class="inline-flex min-h-11 items-center rounded-sm font-medium text-brand underline-offset-4 hover:underline">Lihat detail<span class="sr-only"> peristiwa {{ $event['id'] }}</span></a></td>
                    </tr>
                @endforeach
            </x-table>
        </div>
        <ul class="divide-y divide-line border-y border-line lg:hidden" aria-label="Daftar peristiwa audit">
            @foreach($events as $event)
                <li class="space-y-3 py-6">
                    <p class="text-sm text-muted"><time datetime="{{ $event['time_iso'] }}">{{ $event['time'] }}</time></p>
                    <p class="break-words font-semibold">{{ $event['action'] }}</p>
                    <dl class="grid grid-cols-[5rem_minmax(0,1fr)] gap-x-3 gap-y-2 text-sm leading-6">
                        <dt class="text-muted">Pelaku</dt><dd class="break-words">{{ $event['actor_username'] }}<span class="block text-muted">{{ $event['actor_role'] }}</span></dd>
                        <dt class="text-muted">Sasaran</dt><dd class="break-words">{{ $event['target_label'] ?? 'Tanpa sasaran khusus' }}</dd>
                    </dl>
                    <a href="{{ route('owner.audit.show', $event['id']) }}" class="inline-flex min-h-11 items-center rounded-sm text-sm font-medium text-brand underline-offset-4 hover:underline">Lihat detail<span class="sr-only"> peristiwa {{ $event['id'] }}</span></a>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$events" />
    @endif
</x-layouts.workspace>
