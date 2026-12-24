@extends('layouts.admin')

@section('title', 'MAXCARE INTERNATIONAL Cases & Quotations')

@section('content')
<div class="space-y-4">
    <x-ui.table :headers="['Case No', 'Patient / Country', 'Treatment / Currency', 'Assigned Specialist', 'Status / Quotes', 'Action']">
        @forelse($cases as $c)
        <tr class="hover:bg-[#F7F5F0]/60 transition">
            <td class="py-4 px-4 font-mono text-xs font-bold text-[#063833]">{{ $c->case_no }}</td>
            <td class="py-4 px-4">
                <div class="font-semibold text-[#182B28]">{{ $c->patient?->full_name }}</div>
                <div class="text-xs text-[#53615D]">{{ $c->origin_country_code }} &bull; {{ $c->patient?->mrn }}</div>
            </td>
            <td class="py-4 px-4 text-xs">
                <div class="font-semibold text-[#182B28]">{{ $c->primaryService?->title ?? 'Custom Multi-Procedure' }}</div>
                <div class="text-[#53615D]">Currency: {{ $c->preferred_currency }}</div>
            </td>
            <td class="py-4 px-4 text-xs">{{ $c->specialist?->name ?? 'Pending Assignment' }}</td>
            <td class="py-4 px-4 text-xs space-x-1">
                <x-ui.badge variant="gold">{{ strtoupper(str_replace('_', ' ', $c->status)) }}</x-ui.badge>
                <span class="text-[#53615D]">({{ $c->quotations->count() }} quotes)</span>
            </td>
            <td class="py-4 px-4">
                <x-ui.button :href="route('admin.international.show', $c)" variant="secondary" size="sm">Manage Case</x-ui.button>
            </td>
        </tr>
        @empty
        <tr><td colspan="6" class="p-6"><x-ui.empty-state icon="globe" title="No International Cases Yet" description="Cases submitted via MAXCARE INTERNATIONAL will appear here for specialist review and dual-control quotations." /></td></tr>
        @endforelse
    </x-ui.table>
    <x-ui.pagination :paginator="$cases" />
</div>
@endsection
