@extends('layouts.admin')

@section('title', 'International Case: ' . $internationalCase->case_no)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5 space-y-6">
        <x-ui.card padding="p-6" class="space-y-4 text-xs">
            <div class="flex items-center justify-between border-b border-[#E6E9E5] pb-3">
                <h1 class="text-base font-bold text-[#182B28]">Case Summary &amp; Logistics</h1>
                <x-ui.badge variant="gold">{{ strtoupper(str_replace('_', ' ', $internationalCase->status)) }}</x-ui.badge>
            </div>
            <div class="space-y-1.5 text-[#53615D]">
                <div><strong class="text-[#182B28]">Patient:</strong> {{ $internationalCase->patient?->full_name }} ({{ $internationalCase->patient?->mrn }})</div>
                <div><strong class="text-[#182B28]">Country / Currency:</strong> {{ $internationalCase->origin_country_code }} / {{ $internationalCase->preferred_currency }}</div>
                <div><strong class="text-[#182B28]">Arrival / Stay:</strong> {{ $internationalCase->preferred_arrival_date?->format('M d, Y') ?? 'Flexible' }} ({{ $internationalCase->estimated_stay_days ?? '-' }} days)</div>
                <div><strong class="text-[#182B28]">Logistics:</strong>
                    {{ $internationalCase->needs_airport_pickup ? 'Airport Pickup, ' : '' }}
                    {{ $internationalCase->needs_hotel_assistance ? 'Hotel Help, ' : '' }}
                    {{ $internationalCase->needs_visa_letter ? 'Visa Letter' : '' }}
                </div>
            </div>
            <div class="bg-[#F7F5F0] p-3.5 rounded-xl border border-[#E6E9E5]">
                <strong class="block text-[#182B28] mb-1">Encrypted Clinical Summary:</strong>
                <p class="text-[#53615D] leading-relaxed">{{ $internationalCase->clinical_summary_enc }}</p>
            </div>

            <form action="{{ route('admin.international.update', $internationalCase) }}" method="POST" class="space-y-3 pt-3 border-t border-[#E6E9E5]">
                @csrf @method('PATCH')
                <select name="assigned_specialist_id" class="mc-control text-xs">
                    <option value="">Assign Reviewing Specialist...</option>
                    @foreach($specialists as $sp)
                        <option value="{{ $sp->id }}" {{ $internationalCase->assigned_specialist_id == $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="mc-control text-xs">
                    @foreach(['intake', 'clinical_review', 'quotation_draft', 'quotation_sent', 'accepted', 'travel_scheduled', 'in_treatment', 'post_op_followup', 'closed'] as $st)
                        <option value="{{ $st }}" {{ $internationalCase->status === $st ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <x-ui.button type="submit" variant="primary" size="sm" class="w-full">Update Case Status</x-ui.button>
            </form>
        </x-ui.card>

        @if($internationalCase->documents->isNotEmpty())
        <x-ui.card padding="p-6" class="space-y-3 text-xs">
            <h2 class="font-bold text-[#182B28]">Uploaded Clinical X-Rays / Photos (Private Vault)</h2>
            @foreach($internationalCase->documents as $doc)
            <div class="flex justify-between items-center bg-[#F7F5F0] border border-[#E6E9E5] p-3 rounded-xl">
                <span class="font-semibold text-[#182B28]">{{ strtoupper($doc->category) }} ({{ round($doc->size_bytes / 1024) }} KB)</span>
                <a href="{{ route('admin.documents.download', $doc) }}" class="text-[#063833] font-bold hover:underline">Download</a>
            </div>
            @endforeach
        </x-ui.card>
        @endif
    </div>

    <div class="lg:col-span-7 space-y-6">
        @can('quotations.draft_send')
        <x-ui.card padding="p-6" class="space-y-4">
            <div class="border-b border-[#E6E9E5] pb-3">
                <h2 class="text-base font-bold text-[#182B28]">Prepare Multi-Currency Quotation (Dual-Control Approval)</h2>
            </div>
            <form action="{{ route('admin.quotations.store', $internationalCase) }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <x-ui.select name="currency_code" label="Currency">
                        @foreach(['USD', 'GBP', 'AED', 'SAR', 'EUR', 'PKR'] as $c)
                            <option value="{{ $c }}" {{ $internationalCase->preferred_currency === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input type="date" name="valid_until" label="Valid Until" :value="now()->addDays(30)->toDateString()" required />
                    <x-ui.input type="number" step="0.01" name="discount_amount" label="Discount" value="0" />
                </div>
                <div class="grid grid-cols-12 gap-2">
                    <input type="text" name="items[0][description]" required placeholder="Procedure / Package Description" class="col-span-6 mc-control text-xs">
                    <input type="number" name="items[0][quantity]" value="1" min="1" required class="col-span-2 mc-control text-xs">
                    <input type="number" step="0.01" name="items[0][unit_price]" required placeholder="Unit Price" class="col-span-4 mc-control text-xs">
                </div>
                <textarea name="clinical_assumptions" rows="2" placeholder="Clinical assumptions & inclusions/exclusions..." class="mc-control text-xs"></textarea>
                <x-ui.button type="submit" variant="primary" size="sm" icon="file-plus">Create Quotation Draft</x-ui.button>
            </form>
        </x-ui.card>
        @endcan

        <x-ui.card padding="p-6" class="space-y-4">
            <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Quotation Versions &amp; Approval Pipeline</h2>
            @forelse($internationalCase->quotations as $q)
            <div class="p-4 rounded-2xl bg-[#F7F5F0] border border-[#E6E9E5] space-y-3 text-xs">
                <div class="flex justify-between items-center">
                    <strong class="font-mono text-[#063833]">{{ $q->quote_no }}</strong>
                    <x-ui.badge variant="teal">{{ strtoupper(str_replace('_', ' ', $q->status)) }}</x-ui.badge>
                </div>
                <div class="font-extrabold text-base text-[#182B28]">{{ $q->currency_code }} {{ number_format((float) $q->total_amount, 2) }} <span class="text-xs font-normal text-[#53615D]">(Valid until {{ $q->valid_until?->format('M d, Y') }})</span></div>
                <div class="flex flex-wrap gap-2">
                    @can('quotations.verify_clinical')
                        @if(in_array($q->status, ['draft', 'pending_clinical_review'], true))
                        <form action="{{ route('admin.quotations.verify', $q) }}" method="POST">@csrf
                            <x-ui.button type="submit" variant="secondary" size="sm" icon="stethoscope">1. Clinically Verify (Doctor)</x-ui.button>
                        </form>
                        @endif
                    @endcan
                    @can('quotations.approve_commercial')
                        @if($q->clinically_verified_at && in_array($q->status, ['pending_approval', 'approved'], true))
                        <form action="{{ route('admin.quotations.approve', $q) }}" method="POST">@csrf
                            <x-ui.button type="submit" variant="primary" size="sm" icon="check-circle">2. Approve &amp; Issue Token Link</x-ui.button>
                        </form>
                        @endif
                    @endcan
                </div>
            </div>
            @empty
            <p class="text-xs text-[#53615D]">No quotations drafted yet.</p>
            @endforelse
        </x-ui.card>
    </div>
</div>
@endsection
