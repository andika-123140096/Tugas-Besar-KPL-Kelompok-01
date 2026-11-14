@props(['route' => null, 'current' => false])
@php($href = $route && Illuminate\Support\Facades\Route::has($route) ? route($route) : null)
@if($href)
    <a href="{{ $href }}" @if($current) aria-current="page" @endif {{ $attributes->class(['rounded-lg px-3 py-2.5 text-sm font-medium', 'bg-brand-soft text-brand' => $current, 'text-muted hover:bg-neutral-50 hover:text-ink' => !$current]) }}>{{ $slot }}</a>
@else
    <span aria-disabled="true" title="Segera tersedia" {{ $attributes->class(['cursor-default rounded-lg px-3 py-2.5 text-sm text-neutral-400']) }}>{{ $slot }}</span>
@endif
