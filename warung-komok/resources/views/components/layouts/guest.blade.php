@props(['title', 'description' => null])
<x-layouts.customer :title="$title" :full-bleed="true">
    <div class="grid flex-1 lg:grid-cols-[.9fr_1.1fr]">
        <div class="flex flex-col justify-center gap-3 bg-brand px-4 py-8 text-white sm:px-8 lg:px-[clamp(2rem,5vw,6rem)]">
            <p class="text-[clamp(2.75rem,5.5vw,4.5rem)] leading-none font-extrabold tracking-[-.055em]">Belanja dekat.</p>
            <p class="max-w-[34ch] text-sm leading-6 text-brand-soft">Warung Komok melayani empat desa dan kelurahan di Lampung.</p>
        </div>
        <div class="flex items-center px-4 py-8 sm:px-8 sm:py-12 lg:px-[clamp(2rem,5vw,6rem)]">
            <div class="w-full max-w-md">
                <x-page-header :title="$title" :description="$description" :divider="false" />
                {{ $slot }}
                @isset($footer)<div class="mt-6 border-t border-line pt-5 text-sm leading-6 text-muted">{{ $footer }}</div>@endisset
            </div>
        </div>
    </div>
</x-layouts.customer>
