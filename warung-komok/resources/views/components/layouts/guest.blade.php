@props(['title', 'description' => null])
<x-layouts.document :title="$title">
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-line">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <x-brand />
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center gap-1 rounded-sm text-sm text-muted hover:text-ink"><x-icon name="back" class="size-4" /><span class="hidden sm:inline">Kembali ke </span>beranda</a>
            </div>
        </header>
        <main id="konten-utama" class="mx-auto flex w-full max-w-[448px] flex-1 flex-col justify-center px-5 py-10 sm:px-6 sm:py-14">
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ $title }}</h1>
            @if($description)<p class="mt-2 text-sm leading-6 text-muted">{{ $description }}</p>@endif
            <div class="mt-7">{{ $slot }}</div>
            @isset($footer)<div class="mt-6 border-t border-line pt-5 text-sm leading-6 text-muted">{{ $footer }}</div>@endisset
        </main>
        <footer class="px-4 py-5 text-center text-xs text-muted">Warung Komok, Lampung</footer>
    </div>
</x-layouts.document>
