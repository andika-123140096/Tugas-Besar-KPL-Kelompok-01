@props(['name', 'invalid' => false])
<select id="{{ $name }}" name="{{ $name }}" @if($invalid) aria-invalid="true" @endif {{ $attributes->class(['block min-h-12 w-full rounded-lg border bg-white px-3.5 py-3 text-base', 'border-brand' => $invalid, 'border-line' => !$invalid]) }}>{{ $slot }}</select>
