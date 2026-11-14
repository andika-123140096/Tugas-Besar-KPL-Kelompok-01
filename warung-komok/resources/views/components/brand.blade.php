@props(['collapsible' => false])
<a href="{{ route('home') }}" {{ $attributes->class(['inline-flex shrink-0 items-center gap-2.5 rounded-sm text-ink']) }} aria-label="Warung Komok, halaman utama">
    <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-md bg-brand text-base font-semibold text-white">K</span>
    <span @class(['whitespace-nowrap text-base font-semibold tracking-tight', 'lg:group-data-[collapsed=true]/workspace:sr-only' => $collapsible])>Warung Komok</span>
</a>
