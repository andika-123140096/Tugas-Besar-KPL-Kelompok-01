@props(['route' => null, 'current' => false, 'icon' => null, 'variant' => 'navbar'])
@php
    $href = $route && Illuminate\Support\Facades\Route::has($route) ? route($route) : null;
    $standard = ! in_array($variant, ['tab', 'drawer'], true);
@endphp
@if($href)
    <a href="{{ $href }}" @if($current) aria-current="page" @endif {{ $attributes->class([
        'drawer-link' => $variant === 'drawer',
        'flex min-h-11 shrink-0 items-center gap-2.5 text-sm font-semibold focus-visible:-outline-offset-2' => $variant !== 'drawer',
        'rounded-lg px-3' => $standard,
        'border-b-2 px-1 py-3' => $variant === 'tab',
        'border-brand text-brand' => $variant === 'tab' && $current,
        'border-transparent text-muted hover:border-neutral-300 hover:text-ink' => $variant === 'tab' && !$current,
        'bg-brand-soft text-brand' => $standard && $current,
        'text-muted hover:text-ink' => $standard && !$current,
        'hover:bg-white' => $variant === 'workspace' && !$current,
        'hover:bg-surface' => $standard && $variant !== 'workspace' && !$current,
    ]) }}>
        @if($icon && $variant !== 'tab')<x-icon :name="$icon" />@endif
        <span @class(['truncate' => $variant !== 'drawer'])>{{ $slot }}</span>
    </a>
@endif
