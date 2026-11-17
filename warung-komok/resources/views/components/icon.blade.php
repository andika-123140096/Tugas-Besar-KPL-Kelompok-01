@props(['name'])
@php
    $path = match ($name) {
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'close' => 'm6 6 12 12M6 18 18 6',
        'chevron' => 'm9 5 7 7-7 7',
        'back' => 'm14 6-6 6 6 6',
        'store' => 'M4 10v10h16V10M3 10l2-6h14l2 6M3 10v1a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0v-1M9 20v-6h6v6',
        'bag' => 'M5 7h14l1 14H4L5 7Zm3 0V6a4 4 0 0 1 8 0v1',
        'receipt' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6M9 12h6',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.87M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7-7.87a4 4 0 0 1 0 7.75',
        'settings' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm-2-5h4l.7 2.1 2 .9 2.1-.5 2 3.5-1.5 1.6v2.8l1.5 1.6-2 3.5-2.1-.5-2 .9L14 21h-4l-.7-2.1-2-.9-2.1.5-2-3.5 1.5-1.6v-2.8L3.2 9l2-3.5 2.1.5 2-.9L10 3Z',
        'chart' => 'M4 3v17h17M9 16v-5M14 16V7M19 16V4',
        'login' => 'M15 4h5v16h-5M4 12h11m-4-4 4 4-4 4',
        'user-plus' => 'M14 19H3v-2a4 4 0 0 1 4-4h3a4 4 0 0 1 3.46 2M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm9 3v6m-3-3h6',
        'exit' => 'M9 4H4v16h5M14 8l4 4-4 4M8 12h12',
        'pin' => 'M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 0 1 14 0Zm-7-3a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z',
        'check' => 'm5 12 4 4L19 6',
        'info' => 'M12 8h.01M11 12h1v5M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Z',
        'plus' => 'M12 5v14M5 12h14',
        'device' => 'M3 4h18v12H3V4Zm5 16h8M12 16v4',
        default => 'M12 8v5M12 17h.01M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Z',
    };
@endphp
<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" {{ $attributes->class(['size-5 shrink-0']) }}><path d="{{ $path }}" /></svg>
