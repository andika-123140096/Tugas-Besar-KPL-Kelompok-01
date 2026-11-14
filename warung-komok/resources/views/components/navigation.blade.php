@props(['items', 'variant' => 'sidebar', 'collapsible' => false])
@foreach($items as $item)
    <x-nav-link :route="$item['route']" :current="request()->routeIs($item['active'])" :icon="$item['icon']" :variant="$variant" :collapsible="$collapsible">{{ $item['label'] }}</x-nav-link>
@endforeach
