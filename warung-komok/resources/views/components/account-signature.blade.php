@props(['user'])
<div {{ $attributes->class(['flex min-w-0 items-center gap-3 rounded-lg']) }}>
    <x-marble-avatar :name="$user->full_name" />
    <div class="min-w-0">
        <p class="truncate text-sm font-semibold" title="{{ $user->full_name }}">{{ $user->full_name }}</p>
        <p class="mt-0.5 text-xs text-muted">{{ $user->role->label() }}</p>
    </div>
</div>
