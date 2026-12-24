@extends('layouts.admin')

@section('title', 'Immutable Security & PHI Audit Logs')

@section('content')
<div class="space-y-6">
    <x-ui.card padding="p-5" class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-xs text-[#53615D] font-medium max-w-2xl">Append-only audit trail recording authentications, PHI accesses, document downloads, QR scans, CSV exports, and configuration changes.</p>
        <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="flex gap-2 items-center">
            <select name="action" class="mc-control py-2 text-xs sm:w-56">
                <option value="">All Actions</option>
                @foreach($actions as $act)
                    <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" variant="primary" size="sm">Filter</x-ui.button>
            <x-ui.button :href="route('admin.audit-logs.index')" variant="secondary" size="sm">Reset</x-ui.button>
        </form>
    </x-ui.card>

    <div class="space-y-4">
        <x-ui.table :headers="['Timestamp', 'Actor / Role', 'Action', 'Subject', 'IP / Redacted Details']">
            @forelse($logs as $log)
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-3 px-4 font-mono text-xs whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                <td class="py-3 px-4 text-xs">
                    <strong class="text-[#182B28]">{{ $log->actor?->name ?? 'Guest / System' }}</strong>
                    <div class="text-[#53615D]">{{ $log->actor_role }}</div>
                </td>
                <td class="py-3 px-4"><x-ui.badge variant="teal">{{ $log->action }}</x-ui.badge></td>
                <td class="py-3 px-4 font-mono text-xs">{{ $log->subject_type ? class_basename($log->subject_type) . '#' . $log->subject_id : '-' }}</td>
                <td class="py-3 px-4 font-mono text-[11px] text-[#53615D]">{{ $log->ip_address }} {{ $log->new_values_redacted ? '— ' . json_encode($log->new_values_redacted) : '' }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="p-6"><x-ui.empty-state icon="scroll-text" title="No Audit Events Logged Yet" description="Security and clinical PHI audit events are recorded automatically." /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$logs" />
    </div>
</div>
@endsection
