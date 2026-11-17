@props(['name', 'type' => 'text', 'value' => null, 'invalid' => false])
@php($type = strtolower($type))
<input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if(is_scalar($value) && $type !== 'password') value="{{ $value }}" @endif @if($invalid) aria-invalid="true" @endif {{ $attributes->class(['block min-h-11 w-full rounded-lg border bg-white px-3 py-2.5 text-base leading-6 placeholder:text-neutral-400 disabled:bg-surface disabled:text-muted', 'border-brand' => $invalid, 'border-control' => !$invalid]) }}>
