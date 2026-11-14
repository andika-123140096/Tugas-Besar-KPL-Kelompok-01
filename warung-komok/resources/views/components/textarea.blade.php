@props(['name', 'invalid' => false])
<textarea id="{{ $name }}" name="{{ $name }}" @if($invalid) aria-invalid="true" @endif {{ $attributes->class(['block min-h-32 w-full resize-y rounded-lg border bg-white px-3.5 py-3 text-base leading-7', 'border-brand' => $invalid, 'border-line' => !$invalid]) }}>{{ $slot }}</textarea>
