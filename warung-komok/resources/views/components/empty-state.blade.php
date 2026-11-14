@props(['title', 'description' => null])
<div {{ $attributes->class(['flex flex-col items-center rounded-xl border border-dashed border-line px-6 py-16 text-center']) }}>
    <svg aria-hidden="true" viewBox="0 0 48 48" fill="none" class="mb-6 size-12 text-neutral-400"><path d="M9 17h30v23H9V17ZM6 17l5-9h26l5 9M18 40V27h12v13M6 17v4a5 5 0 0 0 9 3 5 5 0 0 0 9 0 5 5 0 0 0 9 0 5 5 0 0 0 9-3v-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <h2 class="text-lg font-semibold">{{ $title }}</h2>
    @if($description)<p class="mt-2 max-w-sm text-sm leading-6 text-muted">{{ $description }}</p>@endif
    @if($slot->isNotEmpty())<div class="mt-6">{{ $slot }}</div>@endif
</div>
