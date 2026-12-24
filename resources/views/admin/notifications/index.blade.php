@extends('layouts.admin')

@section('title', 'Notification Templates & Masked Delivery Telemetry')

@section('content')
<div class="space-y-6">
    @can('notifications.templates.manage')
    <x-ui.card padding="p-6" class="space-y-4">
        <div class="border-b border-[#E6E9E5] pb-3">
            <h1 class="text-base font-bold text-[#182B28]">Notification Templates (Email / WhatsApp / SMS)</h1>
            <p class="text-xs text-[#53615D]">Manage patient-facing messaging templates across appointments, camps, and international quotations.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($templates as $tpl)
            <form action="{{ route('admin.notifications.templates.update', $tpl) }}" method="POST" class="p-4 rounded-2xl bg-[#F7F5F0] border border-[#E6E9E5] space-y-2.5 text-xs">
                @csrf
                <div class="flex justify-between items-center">
                    <strong class="font-mono text-[#063833]">{{ $tpl->code }}</strong>
                    <x-ui.badge variant="teal">{{ strtoupper($tpl->channel) }}</x-ui.badge>
                </div>
                <input type="text" name="subject" value="{{ $tpl->subject }}" class="mc-control text-xs">
                <textarea name="body_template" rows="3" required class="mc-control text-xs font-mono">{{ $tpl->body_template }}</textarea>
                <div class="flex justify-between items-center pt-1">
                    <label class="flex items-center gap-1.5 font-semibold text-[#182B28]">
                        <input type="checkbox" name="is_active" value="1" {{ $tpl->is_active ? 'checked' : '' }} class="rounded text-[#063833]"> Active
                    </label>
                    <x-ui.button type="submit" variant="primary" size="sm">Save</x-ui.button>
                </div>
            </form>
            @endforeach
        </div>
    </x-ui.card>
    @endcan

    <x-ui.card padding="p-6" class="space-y-4">
        <h2 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Delivery Logs (Recipients Masked for Privacy)</h2>
        <x-ui.table :headers="['Timestamp', 'Template', 'Channel', 'Recipient', 'Status']">
            @forelse($logs as $log)
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-3 px-4 text-xs">{{ $log->created_at?->format('M d, Y g:i A') }}</td>
                <td class="py-3 px-4 font-mono text-xs text-[#063833]">{{ $log->template?->code ?? 'ad-hoc' }}</td>
                <td class="py-3 px-4 uppercase font-bold text-xs">{{ $log->channel }}</td>
                <td class="py-3 px-4 font-mono text-xs">{{ $log->recipient_masked }}</td>
                <td class="py-3 px-4">
                    <x-ui.badge :variant="$log->status === 'failed' ? 'red' : 'success'">{{ strtoupper($log->status) }}</x-ui.badge>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="p-6"><x-ui.empty-state icon="bell" title="No Notification Deliveries Logged" description="Automated appointment, camp, and quotation notifications will appear here with masked recipients." /></td></tr>
            @endforelse
        </x-ui.table>
        <x-ui.pagination :paginator="$logs" />
    </x-ui.card>
</div>
@endsection
