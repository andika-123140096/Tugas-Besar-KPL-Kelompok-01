@props(['title', 'description' => null, 'icon' => 'store'])
<div {{ $attributes->class(['grid grid-cols-[auto_minmax(0,1fr)] items-center gap-3 rounded-xl border border-line bg-surface p-4 sm:gap-4 sm:p-5']) }}>
    <span class="grid size-11 place-items-center rounded-xl bg-brand-soft text-brand"><x-icon :name="$icon" /></span>
    <div class="min-w-0"><p class="font-semibold leading-6">{{ $title }}</p>
        @if($description)<p class="mt-1 max-w-lg text-sm leading-6 text-muted">{{ $description }}</p>@endif
        @if($slot->isNotEmpty())<div class="mt-4">{{ $slot }}</div>@endif
    </div>
</div>
