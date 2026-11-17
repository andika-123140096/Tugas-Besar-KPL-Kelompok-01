<x-layouts.workspace title="Link password">
    <x-page-header title="Link siap diserahkan" description="Salin link sekarang, lalu kirim manual melalui WhatsApp pribadi ke nomor pemilik yang sudah dikonfirmasi." />
    <div class="max-w-2xl">
        <dl class="mb-6 grid gap-5 rounded-xl border border-line p-5 text-sm sm:grid-cols-2">
            <div><dt class="text-muted">Penerima</dt><dd class="mt-2 font-medium">{{ $target->full_name }} ({{ $target->username }})</dd></div>
            <div><dt class="text-muted">Nomor WhatsApp</dt><dd class="mt-2 font-medium">{{ $target->phone }}</dd></div>
            <div><dt class="text-muted">Berlaku sampai</dt><dd class="mt-2 font-medium">{{ $expires_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</dd></div>
        </dl>
        <label for="recovery-link" class="mb-2 block text-sm font-medium">Link password baru</label>
        <textarea id="recovery-link" readonly data-recovery-link rows="3" class="block w-full resize-none rounded-lg border border-control px-3.5 py-3 text-sm leading-6" spellcheck="false">{{ $url }}</textarea>
        <div class="mt-4"><x-button data-copy-recovery-link>Salin link</x-button></div>
        <p data-recovery-copy-status role="status" class="mt-4 text-sm leading-6 text-muted">Link hanya ditampilkan di sini dan tidak dapat dibuka kembali dari halaman akun.</p>
        <p class="mt-6 text-sm leading-6 text-muted">Link berlaku 1 jam dan hanya sekali pakai. Link sebelumnya sudah tidak berlaku. Jangan kirim ke grup atau penerima lain.</p>
    </div>
</x-layouts.workspace>
