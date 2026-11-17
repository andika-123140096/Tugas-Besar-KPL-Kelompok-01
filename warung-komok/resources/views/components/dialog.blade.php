@props(['id', 'title'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class(['fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl border border-line bg-white p-5 shadow-xl backdrop:bg-ink/45 sm:p-6']) }}>
    <h2 id="{{ $id }}-title" class="text-xl font-bold tracking-tight">{{ $title }}</h2>
    <div class="mt-4 text-sm leading-6 text-muted">{{ $slot }}</div>
    <div class="mt-7 flex flex-wrap justify-end gap-3">
        <form method="dialog"><x-button variant="secondary" type="submit">Batal</x-button></form>
        @isset($actions){{ $actions }}@endisset
    </div>
</dialog>
