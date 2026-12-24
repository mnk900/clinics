@extends('layouts.admin')

@section('title', 'Schedule Lockout & Doctor Leave Manager')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    <!-- Add Blocked Slot Form -->
    <x-ui.card class="lg:col-span-4 space-y-5" padding="p-6">
        <div class="border-b border-[#E6E9E5] pb-3">
            <h1 class="text-lg font-bold text-[#182B28]">Block Schedule / Lockout</h1>
            <p class="text-xs text-[#53615D]">Prevent online slots for doctor leave, holidays, or maintenance.</p>
        </div>

        <form action="{{ route('admin.blocked-slots.store') }}" method="POST" class="space-y-4">
            @csrf
            <x-ui.select name="specialist_id" label="Target Specialist (Optional)" placeholder="Entire Clinic Lockout">
                @foreach($specialists as $spec)
                    <option value="{{ $spec->id }}">{{ $spec->name }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.input type="date" name="date" label="Lockout Date" required min="{{ date('Y-m-d') }}" />

            <div class="grid grid-cols-2 gap-3">
                <x-ui.input type="time" name="start_time" label="Start Time" value="10:00" required />
                <x-ui.input type="time" name="end_time" label="End Time" value="20:00" required />
            </div>

            <x-ui.input name="reason" label="Reason / Notes" placeholder="e.g. Doctor Conference / Maintenance" />

            <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="shield-alert">
                Enforce Schedule Lockout
            </x-ui.button>
        </form>
    </x-ui.card>

    <!-- Blocked Slots Table -->
    <div class="lg:col-span-8 space-y-4">
        <x-ui.card padding="p-6" class="space-y-4">
            <div class="border-b border-[#E6E9E5] pb-3">
                <h2 class="text-lg font-bold text-[#182B28]">Active Lockouts &amp; Leaves</h2>
            </div>

            <x-ui.table :headers="['Date', 'Scope', 'Time Window', 'Reason', 'Action']">
                @forelse($blockedSlots as $bs)
                <tr class="hover:bg-[#F7F5F0]/60 transition">
                    <td class="py-3.5 px-4 font-bold text-[#182B28]">{{ date('M d, Y', strtotime($bs->date)) }}</td>
                    <td class="py-3.5 px-4 text-xs">
                        <x-ui.badge :variant="$bs->specialist ? 'teal' : 'red'">
                            {{ $bs->specialist ? $bs->specialist->name : 'ALL CLINIC' }}
                        </x-ui.badge>
                    </td>
                    <td class="py-3.5 px-4 text-xs font-semibold text-[#182B28]">
                        {{ date('h:i A', strtotime($bs->start_time)) }} – {{ date('h:i A', strtotime($bs->end_time)) }}
                    </td>
                    <td class="py-3.5 px-4 text-xs text-[#53615D]">{{ $bs->reason ?? 'Staff Lockout' }}</td>
                    <td class="py-3.5 px-4">
                        <form action="{{ route('admin.blocked-slots.destroy', $bs->id) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" onclick="return confirm('Remove this schedule lockout?')" variant="danger" size="sm">Remove</x-ui.button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="p-6"><x-ui.empty-state icon="calendar" title="No Active Lockouts" description="All verified clinic hours are currently open for booking." /></td></tr>
                @endforelse
            </x-ui.table>
            <x-ui.pagination :paginator="$blockedSlots" />
        </x-ui.card>
    </div>

</div>
@endsection
