@props(['title', 'description' => null, 'divider' => true, 'compact' => false])
<div {{ $attributes->class([
    'flex flex-wrap items-end justify-between gap-4',
    'mb-2' => $compact,
    'mb-6 sm:mb-8' => !$compact,
    'border-b border-line pb-5' => $divider,
]) }}>
    <div class="min-w-0">
        <h1 class="text-[clamp(2rem,5vw,3rem)] leading-[1.04] font-bold tracking-[-.052em] text-ink">{{ $title }}</h1>
        @if($description)<p class="mt-3 max-w-[62ch] text-sm leading-6 text-muted sm:text-base">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="flex max-w-full flex-wrap gap-2">{{ $actions }}</div>@endisset
</div>
