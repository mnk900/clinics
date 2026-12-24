@extends('layouts.admin')

@section('title', 'Treatment Quotations Pipeline')

@section('content')
<div class="space-y-6">
    <x-ui.search-box
        :action="route('admin.quotations.index')"
        name="search"
        :value="request('search', '')"
        label="Search Treatment Quotations"
        placeholder="Quotation No (QT-...) or International Case Ref (INT-...)..."
        :resetUrl="route('admin.quotations.index')"
    >
        <x-slot:filters>
            <div class="sm:w-48 space-y-1.5">
                <label for="q-status" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Status</label>
                <select id="q-status" name="status" class="mc-control">
                    <option value="">All Statuses</option>
                    @foreach(['draft', 'pending_clinical_review', 'pending_approval', 'sent', 'viewed', 'accepted', 'revision_requested', 'rejected', 'expired'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ strtoupper(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
        </x-slot:filters>
    </x-ui.search-box>

    <div class="space-y-4">
        <x-ui.table :headers="['Quote No', 'Case / Patient', 'Total', 'Clinical Review', 'Status', 'Actions']">
            @forelse($quotations as $q)
            <tr class="hover:bg-[#F7F5F0]/60 transition text-xs">
                <td class="py-3.5 px-4 font-mono font-bold text-[#063833]">{{ $q->quote_no }}</td>
                <td class="py-3.5 px-4">
                    <strong class="text-[#182B28]">{{ $q->internationalCase?->patient?->full_name }}</strong>
                    <div class="font-mono text-[#53615D]">{{ $q->internationalCase?->case_no }}</div>
                </td>
                <td class="py-3.5 px-4 font-extrabold text-[#182B28]">{{ $q->currency_code }} {{ number_format((float) $q->total_amount, 2) }}</td>
                <td class="py-3.5 px-4">
                    @if($q->clinically_verified_at)
                        <x-ui.badge variant="success">{{ $q->clinicalVerifier?->name ?? 'Verified' }}</x-ui.badge>
                    @else
                        <x-ui.badge variant="gold">Pending Clinician</x-ui.badge>
                    @endif
                </td>
                <td class="py-3.5 px-4"><x-ui.badge variant="teal">{{ strtoupper(str_replace('_', ' ', $q->status)) }}</x-ui.badge></td>
                <td class="py-3.5 px-4 space-x-2 whitespace-nowrap">
                    <a href="{{ route('admin.quotations.pdf', $q) }}" class="text-[#063833] font-bold hover:underline">PDF</a>
                    @if($q->internationalCase)
                        <a href="{{ route('admin.international.show', $q->internationalCase) }}" class="text-[#8B6E36] font-bold hover:underline">Manage &rarr;</a>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="p-6"><x-ui.empty-state icon="file-text" title="No Treatment Quotations" description="Create preliminary quotations inside any MAXCARE INTERNATIONAL patient case." /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$quotations" />
    </div>
</div>
@endsection
