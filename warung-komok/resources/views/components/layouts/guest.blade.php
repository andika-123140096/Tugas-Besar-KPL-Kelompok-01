@props(['title', 'description' => null])
<x-layouts.document :title="$title">
    <div class="flex min-h-screen flex-col px-6">
        <header class="mx-auto w-full max-w-7xl py-8"><x-brand /></header>
        <main id="konten-utama" class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-12 sm:pb-28">
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ $title }}</h1>
            @if($description)<p class="mt-3 text-base leading-7 text-muted">{{ $description }}</p>@endif
            <div class="mt-9">{{ $slot }}</div>
            @isset($footer)<div class="mt-7 border-t border-line pt-6 text-sm leading-6 text-muted">{{ $footer }}</div>@endisset
        </main>
        <footer class="pb-6 text-center text-sm text-muted">Warung Komok, Lampung</footer>
    </div>
</x-layouts.document>
