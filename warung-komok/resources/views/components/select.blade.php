@props(['name', 'invalid' => false])
<select id="{{ $name }}" name="{{ $name }}" @if($invalid) aria-invalid="true" @endif {{ $attributes->class(['block min-h-11 w-full rounded-md border bg-white px-3 py-2.5 text-base leading-6', 'border-brand' => $invalid, 'border-line' => !$invalid]) }}>{{ $slot }}</select>
