@props(['caption'])
<div {{ $attributes->class(['overflow-x-auto rounded-xl border border-line']) }}>
    <table class="w-full border-collapse text-left text-sm">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="border-b border-line bg-neutral-50 text-muted"><tr>{{ $head }}</tr></thead>
        <tbody class="divide-y divide-line [&_td]:px-5 [&_td]:py-4">{{ $slot }}</tbody>
    </table>
</div>
