@props(['id', 'title'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" {{ $attributes->class(['fixed inset-0 m-auto w-[calc(100%-3rem)] max-w-md rounded-xl border border-line bg-white p-6 backdrop:bg-black/25']) }}>
    <h2 id="{{ $id }}-title" class="text-xl font-semibold">{{ $title }}</h2>
    <div class="mt-4 text-sm leading-6 text-muted">{{ $slot }}</div>
    <div class="mt-7 flex flex-wrap justify-end gap-3">
        <form method="dialog"><x-button variant="secondary" type="submit">Batal</x-button></form>
        @isset($actions){{ $actions }}@endisset
    </div>
</dialog>
