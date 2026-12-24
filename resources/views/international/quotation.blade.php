@extends('layouts.app')

@section('title', 'Treatment Quotation ' . $quotation->quote_no . ' | MAXCARE INTERNATIONAL')

@section('content')
<section class="py-12 bg-[#F7F5F0] min-h-screen">
    <div class="max-w-4xl mx-auto px-4 space-y-6">
        @if($errors->any())
            <x-ui.alert variant="danger">{{ $errors->first() }}</x-ui.alert>
        @endif

        <x-ui.card padding="p-6 sm:p-10" class="space-y-8">
            <div class="flex flex-col sm:flex-row justify-between items-start gap-4 border-b border-[#E6E9E5] pb-6">
                <div class="space-y-1">
                    <x-ui.badge variant="gold">MAXCARE INTERNATIONAL — Verified Quotation</x-ui.badge>
                    <h1 class="text-2xl font-extrabold text-[#182B28] pt-1">{{ $quotation->quote_no }}</h1>
                    <p class="text-xs text-[#53615D]">Case: {{ $quotation->internationalCase->case_no }} &bull; Version {{ $quotation->version_number }}</p>
                </div>
                <div class="text-left sm:text-right space-y-1.5">
                    <x-ui.badge variant="teal">{{ strtoupper(str_replace('_', ' ', $quotation->status)) }}</x-ui.badge>
                    <div class="text-xs text-[#53615D]">Valid Until: <strong class="text-[#182B28]">{{ $quotation->valid_until?->format('M d, Y') }}</strong></div>
                    <div class="flex sm:justify-end gap-3 print:hidden">
                        <a href="{{ route('international.quote.pdf', $token) }}" class="text-xs font-bold text-[#063833] hover:underline">Download PDF</a>
                        <button type="button" onclick="window.print()" class="text-xs font-semibold text-[#53615D] hover:underline">Print</button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5] text-xs">
                <div class="space-y-1">
                    <div class="text-[#8B6E36] uppercase font-bold">Prepared For</div>
                    <div class="font-bold text-[#182B28] text-sm">{{ $quotation->internationalCase->patient?->full_name }}</div>
                    <div class="text-[#53615D]">MRN: {{ $quotation->internationalCase->patient?->mrn }}</div>
                    <div class="text-[#53615D]">Country: {{ $quotation->internationalCase->origin_country_code }}</div>
                </div>
                <div class="space-y-1">
                    <div class="text-[#8B6E36] uppercase font-bold">Clinical Review &amp; Currency</div>
                    <div class="font-bold text-[#182B28] text-sm">Reviewed by: {{ $quotation->clinicalVerifier?->name ?? 'Maxcare Clinical Board' }}</div>
                    <div class="text-[#53615D]">Currency: {{ $quotation->currency_code }} (Locked Rate: {{ $quotation->exchange_rate_to_pkr }} PKR)</div>
                </div>
            </div>

            <x-ui.table>
                <x-slot:head>
                    <tr>
                        <th class="py-3 px-4">Description</th>
                        <th class="py-3 px-4">Type</th>
                        <th class="py-3 px-4 text-right">Qty</th>
                        <th class="py-3 px-4 text-right">Unit ({{ $quotation->currency_code }})</th>
                        <th class="py-3 px-4 text-right">Total ({{ $quotation->currency_code }})</th>
                    </tr>
                </x-slot:head>
                @foreach($quotation->items as $item)
                <tr>
                    <td class="py-3.5 px-4 font-semibold text-[#182B28]">{{ $item->description }}</td>
                    <td class="py-3.5 px-4 text-xs uppercase text-[#53615D]">{{ $item->item_type }}</td>
                    <td class="py-3.5 px-4 text-right">{{ $item->quantity }}</td>
                    <td class="py-3.5 px-4 text-right">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="py-3.5 px-4 text-right font-bold text-[#063833]">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
                @endforeach
            </x-ui.table>

            <div class="flex justify-end">
                <div class="w-full sm:w-80 space-y-2 text-sm bg-[#F7F5F0] p-5 rounded-2xl border border-[#E6E9E5]">
                    <div class="flex justify-between text-[#53615D]"><span>Subtotal</span><span>{{ $quotation->currency_code }} {{ number_format((float) $quotation->subtotal, 2) }}</span></div>
                    @if($quotation->discount_amount > 0)
                    <div class="flex justify-between text-[#166534]"><span>Discount</span><span>-{{ $quotation->currency_code }} {{ number_format((float) $quotation->discount_amount, 2) }}</span></div>
                    @endif
                    <div class="flex justify-between text-lg font-extrabold text-[#063833] pt-2.5 border-t border-[#CDD4CE]">
                        <span>Total</span>
                        <span>{{ $quotation->currency_code }} {{ number_format((float) $quotation->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>

            @if($quotation->clinical_assumptions || $quotation->inclusions_exclusions)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-[#53615D] border-t border-[#E6E9E5] pt-6">
                @if($quotation->clinical_assumptions)
                <div><strong class="text-[#182B28] block mb-1">Clinical Assumptions</strong><p>{{ $quotation->clinical_assumptions }}</p></div>
                @endif
                @if($quotation->inclusions_exclusions)
                <div><strong class="text-[#182B28] block mb-1">Inclusions &amp; Exclusions</strong><p>{{ $quotation->inclusions_exclusions }}</p></div>
                @endif
            </div>
            @endif

            @if(in_array($quotation->status, ['sent', 'viewed'], true) && ! $quotation->isExpired())
            <form action="{{ route('international.quote.respond', $token) }}" method="POST" class="border-t border-[#E6E9E5] pt-6 space-y-4 print:hidden">
                @csrf
                <h2 class="text-lg font-bold text-[#182B28]">Your Decision on This Quotation</h2>
                <textarea name="notes" rows="2" placeholder="Optional travel dates or revision questions..." class="mc-control"></textarea>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit" name="decision" value="accepted" variant="primary" icon="check">Accept Quotation &amp; Schedule Travel</x-ui.button>
                    <x-ui.button type="submit" name="decision" value="revision_requested" variant="secondary">Request Revision</x-ui.button>
                    <x-ui.button type="submit" name="decision" value="rejected" variant="ghost">Decline</x-ui.button>
                </div>
            </form>
            @endif
        </x-ui.card>
    </div>
</section>
@endsection
