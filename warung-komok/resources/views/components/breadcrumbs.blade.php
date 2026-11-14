@props(['items' => []])
@if(count($items))
    <nav aria-label="Breadcrumb" {{ $attributes->class(['min-w-0 overflow-x-auto py-1 text-sm']) }}>
        <ol class="flex w-max min-w-0 items-center gap-2">
            @foreach($items as $item)
                <li class="flex items-center gap-2">
                    @unless($loop->first)<x-icon name="chevron" class="size-3.5 text-neutral-400" />@endunless
                    @if(!$loop->last && !empty($item['url']))
                        <a href="{{ $item['url'] }}" class="inline-flex min-h-11 items-center rounded-sm text-muted underline-offset-4 hover:text-ink hover:underline focus-visible:-outline-offset-2">{{ $item['label'] }}</a>
                    @else
                        <span @if($loop->last) aria-current="page" @endif class="inline-flex min-h-11 items-center {{ $loop->last ? 'font-medium text-ink' : 'text-muted' }}">{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
