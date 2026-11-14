@props(['paginator'])
@if($paginator->hasPages())
    <nav aria-label="Navigasi halaman" {{ $attributes->class(['mt-6 flex flex-wrap items-center justify-between gap-4']) }}>
        <p class="text-sm text-muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
        <div class="flex gap-2">
            @if($paginator->onFirstPage())<x-button variant="secondary" disabled>Sebelumnya</x-button>@else<x-button variant="secondary" :href="$paginator->previousPageUrl()" rel="prev">Sebelumnya</x-button>@endif
            @if($paginator->hasMorePages())<x-button variant="secondary" :href="$paginator->nextPageUrl()" rel="next">Berikutnya</x-button>@else<x-button variant="secondary" disabled>Berikutnya</x-button>@endif
        </div>
    </nav>
@endif
