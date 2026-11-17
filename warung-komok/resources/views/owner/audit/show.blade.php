<x-layouts.workspace title="Detail audit log">
    <x-page-header :title="$event['action']" :description="'Peristiwa #'.$event['id']" />

    <div class="grid max-w-5xl items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)] lg:gap-6">
        <div class="rounded-xl border border-line p-4 sm:p-5">
            <dl class="grid gap-5 text-sm sm:grid-cols-2">
                <div><dt class="text-muted">Waktu</dt><dd class="mt-2 leading-6"><time datetime="{{ $event['time_iso'] }}">{{ $event['time'] }}</time></dd></div>
                <div><dt class="text-muted">Alamat IP</dt><dd class="mt-2 wrap-anywhere leading-6">{{ $event['ip_address'] ?? 'Tidak tercatat' }}</dd></div>
                <div>
                    <dt class="text-muted">Pelaku</dt>
                    <dd class="mt-2 wrap-anywhere leading-6"><p class="font-medium">{{ $event['actor_username'] }}</p><p class="text-muted">{{ $event['actor_role'] }}</p></dd>
                </div>
                <div>
                    <dt class="text-muted">Sasaran</dt>
                    <dd class="mt-2 wrap-anywhere leading-6"><p class="font-medium">{{ $event['target_label'] ?? 'Tanpa sasaran khusus' }}</p>@if($event['target_type'])<p class="text-muted">{{ $event['target_type'] }}@if($event['target_id'] !== null) #{{ $event['target_id'] }}@endif</p>@endif</dd>
                </div>
            </dl>
            <p class="mt-4 max-w-xl text-sm leading-6 text-muted">{{ $event['unverified_login'] ? 'Username ini adalah isian percobaan login, bukan identitas pelaku yang sudah diverifikasi.' : 'Identitas pelaku dan sasaran mengikuti catatan saat peristiwa terjadi.' }}</p>

        </div>
        <section aria-labelledby="event-details-heading" class="rounded-xl border border-line bg-surface p-4 sm:p-5">
            <h2 id="event-details-heading" class="text-xl font-bold tracking-tight">Rincian peristiwa</h2>
            @if($event['details'])
                <dl class="mt-5 divide-y divide-line border-y border-line text-sm">
                    @foreach($event['details'] as $label => $value)
                        <div class="grid gap-2 py-5 sm:grid-cols-[minmax(7rem,.8fr)_minmax(0,1fr)]"><dt class="text-muted">{{ $label }}</dt><dd class="wrap-anywhere whitespace-pre-line leading-6">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            @else
                <p class="mt-4 text-sm leading-6 text-muted">Tidak ada rincian tambahan.</p>
            @endif
        </section>
    </div>
</x-layouts.workspace>
