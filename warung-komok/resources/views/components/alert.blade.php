@props(['title', 'error' => false])
<div role="{{ $error ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-3 rounded-xl border p-4', 'border-red-200 bg-brand-soft text-brand' => $error, 'border-emerald-200 bg-emerald-50 text-emerald-900' => !$error]) }}>
    <x-icon :name="$error ? 'info' : 'check'" class="mt-0.5" />
    <div class="min-w-0 wrap-anywhere"><p class="text-sm font-semibold leading-6">{{ $title }}</p>@if($slot->isNotEmpty())<div class="mt-1 text-sm leading-6 text-muted">{{ $slot }}</div>@endif</div>
</div>
