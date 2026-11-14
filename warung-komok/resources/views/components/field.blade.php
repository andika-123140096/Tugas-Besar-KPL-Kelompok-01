@props(['name', 'label', 'hint' => null, 'error' => null])
@php($error = $error ?? (isset($errors) ? $errors->first($name) : null))
<div {{ $attributes->class(['space-y-2']) }}>
    <label for="{{ $name }}" class="block text-sm font-medium">{{ $label }}</label>
    {{ $slot }}
    @if($hint)<p id="{{ $name }}-hint" class="text-sm leading-6 text-muted">{{ $hint }}</p>@endif
    @if($error)<p id="{{ $name }}-error" role="alert" class="text-sm leading-6 text-brand">{{ $error }}</p>@endif
</div>
