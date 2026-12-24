@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'bg-white border border-[#E6E9E5] rounded-2xl overflow-hidden']) }}>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-[#53615D]">
            @if(! empty($headers))
                <thead class="bg-[#F7F5F0] text-[11px] uppercase tracking-wider font-semibold text-[#182B28] border-b border-[#E6E9E5]">
                    <tr>
                        @foreach($headers as $header)
                            <th scope="col" class="py-3.5 px-5 whitespace-nowrap">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-[#E6E9E5] bg-white">
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @if(isset($footer))
        <div class="px-5 py-3.5 border-t border-[#E6E9E5] bg-[#F7F5F0]/50">
            {{ $footer }}
        </div>
    @endif
</div>
