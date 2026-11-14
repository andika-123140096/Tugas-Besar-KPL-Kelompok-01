@props(['title', 'description' => null])
<div {{ $attributes->class(['mb-9 flex flex-wrap items-start justify-between gap-5']) }}>
    <div class="max-w-2xl"><h1 class="text-3xl font-semibold tracking-tight">{{ $title }}</h1>@if($description)<p class="mt-3 text-base leading-7 text-muted">{{ $description }}</p>@endif</div>
    @isset($actions)<div class="flex flex-wrap gap-3">{{ $actions }}</div>@endisset
</div>
