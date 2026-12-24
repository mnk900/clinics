@extends('layouts.admin')

@section('title', 'MAXCARE INTERNATIONAL Enquiry Management')

@section('content')
<div class="space-y-6">
    <!-- Reporting KPIs -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
        @foreach([
            ['Total Enquiries', $summary['total'], 'globe'],
            ['New Intake', $summary['new'], 'inbox'],
            ['Clinical Review', $summary['review_pending'], 'stethoscope'],
            ['Proposal Sent', $summary['proposal_sent'], 'file-text'],
            ['Confirmed / Arrived', $summary['confirmed'], 'plane'],
        ] as [$label, $val, $icon])
        <x-ui.card padding="p-4">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#53615D]">{{ $label }}</p>
                    <p class="mc-heading text-2xl font-extrabold text-[#182B28] mt-1">{{ $val }}</p>
                </div>
                <i data-lucide="{{ $icon }}" aria-hidden="true" class="w-4 h-4 text-[#063833]"></i>
            </div>
        </x-ui.card>
        @endforeach
    </div>

    <!-- Action Bar + Search & Filters -->
    <x-ui.card padding="p-5" class="space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3 border-b border-[#E6E9E5] pb-3">
            <div>
                <h1 class="text-lg font-extrabold text-[#182B28]">International Enquiries &amp; Preliminary Quotations</h1>
                <p class="text-xs text-[#53615D]">Search, filter across all 10 required statuses, assign coordinators/clinicians, and export sanitized reports.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('admin.international.travel.index')" variant="secondary" size="sm" icon="plane">Manage Travel &amp; Stay</x-ui.button>
                @if(auth()->user()->canAny(['appointments.export_pii', 'reports.export_anonymized']))
                    <x-ui.button :href="route('admin.international.export', request()->query())" variant="primary" size="sm" icon="download">Export CSV</x-ui.button>
                @endif
            </div>
        </div>

        <x-ui.search-box
            :action="route('admin.international.index')"
            name="search"
            :value="request('search', '')"
            label="Search International Enquiries"
            placeholder="Case ref (INT-...), patient name, MRN, email..."
            :resetUrl="route('admin.international.index')"
        >
            <x-slot:filters>
                <div class="sm:w-44 space-y-1.5">
                    <label for="if-status" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Status</label>
                    <select id="if-status" name="status" class="mc-control">
                        <option value="">All 10 Statuses</option>
                        @foreach($statuses as $k => $lbl)
                            <option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:w-32 space-y-1.5">
                    <label for="if-country" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Country</label>
                    <select id="if-country" name="country" class="mc-control">
                        <option value="">All</option>
                        @foreach($countries as $ctry)
                            <option value="{{ $ctry }}" {{ request('country') === $ctry ? 'selected' : '' }}>{{ $ctry }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:w-44 space-y-1.5">
                    <label for="if-spec" class="block text-xs font-semibold uppercase tracking-wider text-[#182B28]">Clinician</label>
                    <select id="if-spec" name="specialist_id" class="mc-control">
                        <option value="">All Clinicians</option>
                        @foreach($specialists as $sp)
                            <option value="{{ $sp->id }}" {{ request('specialist_id') == $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>
            </x-slot:filters>
        </x-ui.search-box>
    </x-ui.card>

    <div class="space-y-4">
        <x-ui.table :headers="['Reference', 'Patient / Country', 'Treatment / Pref', 'Assigned Team', 'Status / Quotes', 'Action']">
            @forelse($cases as $c)
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-4 px-4 font-mono text-xs font-bold text-[#063833]">{{ $c->case_no }}</td>
                <td class="py-4 px-4">
                    <div class="font-semibold text-[#182B28]">{{ $c->patient?->full_name }}</div>
                    <div class="text-xs text-[#53615D]">{{ $c->origin_country_code }} &bull; {{ $c->patient?->mrn }}</div>
                </td>
                <td class="py-4 px-4 text-xs">
                    <div class="font-semibold text-[#182B28]">{{ $c->primaryService?->title ?? 'Custom Assessment' }}</div>
                    <div class="text-[#53615D]">{{ $c->preferred_currency }} &bull; {{ \App\Models\InternationalCase::CONSULTATION_TYPES[$c->consultation_preference] ?? 'Enquiry' }}</div>
                </td>
                <td class="py-4 px-4 text-xs text-[#53615D]">
                    <div><strong class="text-[#182B28]">Coord:</strong> {{ $c->coordinator?->name ?? 'Unassigned' }}</div>
                    <div><strong class="text-[#182B28]">Doc:</strong> {{ $c->specialist?->name ?? 'Pending' }}</div>
                </td>
                <td class="py-4 px-4 text-xs space-y-1">
                    <x-ui.badge variant="gold">{{ $c->statusLabel() }}</x-ui.badge>
                    <div class="text-[#53615D]">{{ $c->quotations->count() }} quote(s)</div>
                </td>
                <td class="py-4 px-4">
                    <x-ui.button :href="route('admin.international.show', $c)" variant="secondary" size="sm">Open Workbench</x-ui.button>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="p-6"><x-ui.empty-state icon="globe" title="No Matching International Enquiries" description="Clear filters or wait for new overseas patient submissions." /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$cases" />
    </div>
</div>
@endsection
