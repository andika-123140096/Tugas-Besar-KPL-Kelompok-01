@props(['items', 'variant' => 'sidebar'])
@foreach($items as $item)
    <x-nav-link :route="$item['route']" :current="request()->routeIs($item['active'])" :icon="$item['icon']" :variant="$variant">{{ $item['label'] }}</x-nav-link>
@endforeach
