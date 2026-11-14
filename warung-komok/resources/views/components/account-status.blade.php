@props(['user'])
<span @class(['inline-flex max-w-full items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium leading-5', 'bg-brand/6 text-brand' => $user->lock_reason === App\AccountLockReason::Blocked, 'bg-surface text-muted' => $user->isLocked() && $user->lock_reason !== App\AccountLockReason::Blocked, 'bg-emerald-50 text-emerald-800' => !$user->isLocked()])>
    <span aria-hidden="true" class="size-1.5 shrink-0 rounded-full bg-current"></span>{{ $user->statusLabel() }}
</span>
