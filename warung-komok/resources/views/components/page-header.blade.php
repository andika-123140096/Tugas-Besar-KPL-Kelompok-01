@props(['title', 'description' => null])
<div {{ $attributes->class(['mb-7 flex flex-wrap items-start justify-between gap-4']) }}>
    <div class="min-w-0 max-w-2xl"><h1 class="text-2xl font-semibold tracking-tight wrap-anywhere sm:text-[1.75rem]">{{ $title }}</h1>@if($description)<p class="mt-2 max-w-xl text-sm leading-6 text-muted">{{ $description }}</p>@endif</div>
    @isset($actions)<div class="flex max-w-full flex-wrap gap-2">{{ $actions }}</div>@endisset
</div>
