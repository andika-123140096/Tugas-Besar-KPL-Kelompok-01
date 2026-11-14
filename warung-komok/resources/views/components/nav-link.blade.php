@props(['route' => null, 'current' => false, 'icon' => null, 'variant' => 'navbar', 'collapsible' => false])
@php($href = $route && Illuminate\Support\Facades\Route::has($route) ? route($route) : null)
@if($href)
    <a href="{{ $href }}" @if($current) aria-current="page" @endif @if($collapsible) data-nav-tooltip="{{ trim($slot) }}" @endif {{ $attributes->class([
        'flex min-h-11 shrink-0 items-center gap-3 text-sm font-medium focus-visible:-outline-offset-2',
        'rounded-md px-3' => $variant !== 'tab',
        'border-b-2 px-1 py-3' => $variant === 'tab',
        'border-brand text-brand' => $variant === 'tab' && $current,
        'border-transparent text-muted hover:border-neutral-300 hover:text-ink' => $variant === 'tab' && !$current,
        'bg-brand/6 text-brand' => $variant !== 'tab' && $current,
        'text-muted hover:bg-surface hover:text-ink' => $variant !== 'tab' && !$current,
    ]) }}>
        @if($icon && $variant !== 'tab')<x-icon :name="$icon" />@endif
        <span @class(['truncate', 'lg:group-data-[collapsed=true]/workspace:sr-only' => $collapsible])>{{ $slot }}</span>
    </a>
@endif
