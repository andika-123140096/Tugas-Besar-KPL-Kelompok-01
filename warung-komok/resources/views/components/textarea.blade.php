@props(['name', 'invalid' => false])
<textarea id="{{ $name }}" name="{{ $name }}" @if($invalid) aria-invalid="true" @endif {{ $attributes->class(['block min-h-28 w-full resize-y rounded-lg border bg-white px-3 py-2.5 text-base leading-6', 'border-brand' => $invalid, 'border-control' => !$invalid]) }}>{{ $slot }}</textarea>
