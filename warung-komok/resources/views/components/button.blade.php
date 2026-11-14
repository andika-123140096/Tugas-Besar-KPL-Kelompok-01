@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])
@php
    $styles = [
        'primary' => 'border-transparent bg-brand text-white hover:bg-red-800',
        'secondary' => 'border-line bg-white text-ink hover:bg-neutral-50',
        'danger' => 'border-red-200 bg-white text-brand hover:bg-brand-soft',
        'quiet' => 'border-transparent bg-transparent text-muted hover:text-ink',
    ];
    $classes = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-medium disabled:cursor-not-allowed disabled:opacity-40 '.($styles[$variant] ?? $styles['secondary']);
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$classes]) }}>{{ $slot }}</button>
@endif
