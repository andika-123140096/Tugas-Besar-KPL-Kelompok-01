@props(['title', 'error' => false])
<div role="{{ $error ? 'alert' : 'status' }}" {{ $attributes->class(['flex gap-3 rounded-lg border px-4 py-4', 'border-red-200 bg-brand-soft' => $error, 'border-line bg-neutral-50' => !$error]) }}>
    <span aria-hidden="true" class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border text-xs font-semibold">{{ $error ? '!' : '✓' }}</span>
    <div><p class="text-sm font-medium">{{ $title }}</p>@if($slot->isNotEmpty())<div class="mt-1 text-sm leading-6 text-muted">{{ $slot }}</div>@endif</div>
</div>
