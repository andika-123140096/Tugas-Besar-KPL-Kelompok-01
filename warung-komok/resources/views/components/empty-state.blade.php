@props(['title', 'description' => null])
<div {{ $attributes->class(['flex items-start gap-4 rounded-lg bg-surface px-5 py-8 sm:px-6']) }}>
    <span class="flex size-11 shrink-0 items-center justify-center rounded-md border border-line bg-white text-muted"><x-icon name="store" /></span>
    <div class="min-w-0"><h2 class="font-semibold leading-6">{{ $title }}</h2>
        @if($description)<p class="mt-1.5 max-w-lg text-sm leading-6 text-muted">{{ $description }}</p>@endif
        @if($slot->isNotEmpty())<div class="mt-4">{{ $slot }}</div>@endif
    </div>
</div>
