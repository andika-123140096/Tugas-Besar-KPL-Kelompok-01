@props(['target'])
<dl class="grid grid-cols-1 gap-5 rounded-xl border border-line p-5 text-sm sm:grid-cols-2">
    <div><dt class="text-muted">Nama lengkap</dt><dd class="mt-2 wrap-anywhere font-semibold">{{ $target->full_name }}</dd></div>
    <div><dt class="text-muted">Username</dt><dd class="mt-2 wrap-anywhere font-semibold">{{ $target->username }}</dd></div>
    <div><dt class="text-muted">Nomor telepon</dt><dd class="mt-2 font-medium">{{ $target->phone }}</dd></div>
    <div><dt class="text-muted">Status akun</dt><dd class="mt-2"><x-account-status :user="$target" /></dd></div>
    <div><dt class="text-muted">Terdaftar</dt><dd class="mt-2 font-medium">{{ $target->created_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</dd></div>
    @if($target->isLocked() && $target->lock_reason === App\AccountLockReason::Blocked)
        <div><dt class="text-muted">Diblokir sejak</dt><dd class="mt-2 font-medium">{{ $target->locked_at->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB</dd></div>
        <div class="sm:col-span-2"><dt class="text-muted">Alasan blokir</dt><dd class="mt-2 wrap-anywhere whitespace-pre-line leading-6">{{ $target->blocked_reason ?? 'Belum tercatat.' }}</dd></div>
    @endif
</dl>
