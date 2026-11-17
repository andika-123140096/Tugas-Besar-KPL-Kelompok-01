<x-layouts.account title="Sesi aktif" description="Lihat perangkat yang sedang masuk ke akunmu.">
    @if($errors->any())<x-alert :error="true" :title="$errors->first()" class="mb-8">Pilih kembali sesi yang ingin diakhiri dan masukkan password saat ini.</x-alert>@endif
    <p class="mb-6 text-sm leading-6 text-muted">Nama perangkat dan browser merupakan perkiraan. Gunakan Keluar untuk mengakhiri sesi perangkat ini.</p>
    <ul class="divide-y divide-line border-y border-line">
        @forelse($sessions as $session)
            <li class="flex flex-wrap items-start gap-3 py-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-surface text-brand"><x-icon name="device" /></span>
                <div class="min-w-0 flex-1 basis-40">
                    <p class="font-medium">{{ $session['device'] }}</p>
                    <p class="mt-2 text-sm text-muted">IP: {{ $session['ip'] }}</p>
                    <p class="mt-1 text-sm leading-6 text-muted">Aktivitas terakhir: {{ $session['last_active'] }}</p>
                    @if($session['current'])<p class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-brand-soft px-2 py-1 text-xs font-medium text-brand"><x-icon name="check" class="size-3.5" />Sesi ini</p>@endif
                </div>
                @unless($session['current'])
                    <x-button variant="danger" data-dialog-open="session-confirm" :data-session-revoke-url="route('account.sessions.destroy', $session['handle'])" :data-session-label="$session['device']">Akhiri sesi</x-button>
                @endunless
            </li>
        @empty
            <li class="py-6 text-sm text-muted">Belum ada sesi lain yang tercatat. Muat ulang halaman untuk memperbarui daftar.</li>
        @endforelse
    </ul>
    @if($sessions->contains('current', false))
        <div class="mt-8"><x-button variant="danger" data-dialog-open="session-confirm" :data-session-revoke-url="route('account.sessions.destroy-others')" data-session-label="semua perangkat lain">Akhiri semua sesi lain</x-button></div>
    @endif
    <x-dialog id="session-confirm" title="Akhiri sesi lain">
        <p class="mb-5">Perangkat yang dipilih akan diminta masuk kembali: <span class="font-medium text-ink" data-session-label-output></span>.</p>
        <form id="revoke-session-form" method="POST" action="{{ route('account.sessions.destroy-others') }}">
            @csrf @method('DELETE')
            <x-field name="current_password" label="Password saat ini">
                <x-input name="current_password" type="password" :invalid="$errors->has('current_password')" aria-describedby="current_password-error" autocomplete="current-password" maxlength="128" required />
            </x-field>
        </form>
        <x-slot:actions><x-button type="submit" form="revoke-session-form">Akhiri sesi</x-button></x-slot:actions>
    </x-dialog>
</x-layouts.account>
