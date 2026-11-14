@props(['name', 'type' => 'text', 'value' => null, 'invalid' => false])
@php($type = strtolower($type))
<input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if(is_scalar($value) && $type !== 'password') value="{{ $value }}" @endif @if($invalid) aria-invalid="true" @endif {{ $attributes->class(['block min-h-12 w-full rounded-lg border bg-white px-3.5 py-3 text-base placeholder:text-neutral-400 disabled:bg-neutral-50 disabled:text-muted', 'border-brand' => $invalid, 'border-line' => !$invalid]) }}>
