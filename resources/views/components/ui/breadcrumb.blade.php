@props([
    'items' => [], // [['label' => 'Home', 'url' => '/'], ['label' => 'Current']]
])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'flex items-center flex-wrap gap-2 text-xs font-medium text-[#53615D]']) }}>
    <ol class="inline-flex items-center flex-wrap gap-1.5">
        @foreach($items as $index => $item)
            @if($index > 0)
                <li aria-hidden="true" class="text-[#C6A66B]">/</li>
            @endif
            <li>
                @if(! empty($item['url']) && $index < count($items) - 1)
                    <a href="{{ $item['url'] }}" class="hover:text-[#063833] transition">{{ $item['label'] }}</a>
                @else
                    <span aria-current="page" class="font-semibold text-[#182B28]">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
