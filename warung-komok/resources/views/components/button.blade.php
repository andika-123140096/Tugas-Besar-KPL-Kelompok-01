@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'iconOnly' => false])
@php
    $styles = [
        'primary' => 'border-transparent bg-brand text-white hover:bg-brand-dark',
        'secondary' => 'border-line bg-white text-ink hover:bg-surface',
        'danger' => 'border-red-200 bg-white text-brand hover:bg-brand-soft',
        'quiet' => 'border-transparent bg-transparent text-muted hover:bg-surface hover:text-ink',
    ];
    $classes = 'inline-flex min-h-11 max-w-full items-center justify-center gap-2 rounded-lg border text-center text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-40 '.($iconOnly ? 'size-11 shrink-0 p-0 ' : 'px-4 py-2 ').($styles[$variant] ?? $styles['secondary']);
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$classes]) }}>{{ $slot }}</button>
@endif
