@props([
    'current' => 1,
    'last' => 5,
    'total' => 48,
    'paginator' => null,
])

@if($paginator)
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#53615D]">
        <span>Showing <strong class="text-[#182B28]">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong> of <strong class="text-[#182B28]">{{ $paginator->total() }}</strong> records</span>
        <div>{{ $paginator->links() }}</div>
    </div>
@else
    <nav aria-label="Pagination" class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#53615D]">
        <span>Showing <strong class="text-[#182B28]">1–10</strong> of <strong class="text-[#182B28]">{{ $total }}</strong> records</span>
        <div class="inline-flex items-center gap-1.5">
            <span class="px-3 py-1.5 rounded-lg border border-[#E6E9E5] text-[#8C9895] cursor-not-allowed">Previous</span>
            @for($i = 1; $i <= $last; $i++)
                <button type="button" class="px-3 py-1.5 rounded-lg border font-semibold transition {{ $i === $current ? 'bg-[#063833] text-white border-[#063833]' : 'bg-white text-[#182B28] border-[#E6E9E5] hover:bg-[#F7F5F0]' }}">{{ $i }}</button>
            @endfor
            <button type="button" class="px-3 py-1.5 rounded-lg border border-[#E6E9E5] bg-white text-[#182B28] font-semibold hover:bg-[#F7F5F0]">Next</button>
        </div>
    </nav>
@endif
