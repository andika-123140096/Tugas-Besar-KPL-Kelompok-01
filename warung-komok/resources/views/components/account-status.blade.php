@props(['user'])
<span @class(['inline-flex max-w-full items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold leading-5', 'bg-brand-soft text-brand' => $user->lock_reason === App\AccountLockReason::Blocked, 'bg-amber-50 text-amber-900' => $user->isLocked() && $user->lock_reason !== App\AccountLockReason::Blocked, 'bg-emerald-50 text-emerald-800' => !$user->isLocked()])>
    <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-current"></span>{{ $user->statusLabel() }}
</span>
