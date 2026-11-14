@props(['title', 'error' => false])
<div role="{{ $error ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-3 rounded-md border p-4', 'border-red-200 bg-brand-soft' => $error, 'border-line bg-surface' => !$error]) }}>
    <x-icon :name="$error ? 'info' : 'check'" class="mt-0.5" />
    <div class="min-w-0 wrap-anywhere"><p class="text-sm font-medium leading-6">{{ $title }}</p>@if($slot->isNotEmpty())<div class="mt-1 text-sm leading-6 text-muted">{{ $slot }}</div>@endif</div>
</div>
