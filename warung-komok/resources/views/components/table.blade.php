@props(['caption'])
<div {{ $attributes->class(['overflow-x-auto rounded-xl border border-line']) }}>
    <table class="w-full border-collapse text-left text-sm">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="border-b border-line bg-paper text-xs text-muted"><tr>{{ $head }}</tr></thead>
        <tbody class="divide-y divide-line [&_td]:px-4 [&_td]:py-3 [&_td]:leading-6 [&_tr]:hover:bg-surface/60 [&_tr]:focus-within:bg-surface/60">{{ $slot }}</tbody>
    </table>
</div>
