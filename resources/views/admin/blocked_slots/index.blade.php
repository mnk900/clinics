@extends('layouts.admin')

@section('title', 'Schedule Lockout & Doctor Leave Manager')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
    
    <!-- Add Blocked Slot Form -->
    <div class="lg:col-span-4 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h3 class="text-lg font-bold text-slate-900 font-heading border-b border-slate-100 pb-3">Block Schedule / Lockout</h3>
        
        <form action="{{ route('admin.blocked-slots.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Target Specialist (Optional)</label>
                <select name="specialist_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                    <option value="">Entire Clinic Lockout</option>
                    @foreach($specialists as $spec)
                        <option value="{{ $spec->id }}">{{ $spec->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Lockout Date *</label>
                <input type="date" name="date" required min="{{ date('Y-m-d') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Start Time *</label>
                    <input type="time" name="start_time" value="10:00" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">End Time *</label>
                    <input type="time" name="end_time" value="20:00" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Reason / Notes</label>
                <input type="text" name="reason" placeholder="e.g. Doctor Conference / Maintenance" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-sm">
            </div>

            <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3 rounded-xl transition shadow">
                Enforce Schedule Lockout
            </button>
        </form>
    </div>

    <!-- Blocked Slots Table -->
    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <h3 class="text-lg font-bold text-slate-900 font-heading border-b border-slate-100 pb-3">Active Lockouts & Leaves</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50 text-xs uppercase font-bold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4">Scope</th>
                        <th class="py-3 px-4">Time Window</th>
                        <th class="py-3 px-4">Reason</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse($blockedSlots as $bs)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-3.5 px-4 font-bold text-slate-900">
                            {{ date('M d, Y', strtotime($bs->date)) }}
                        </td>
                        <td class="py-3.5 px-4 text-xs font-semibold text-teal-700">
                            {{ $bs->specialist ? $bs->specialist->name : 'ALL CLINIC' }}
                        </td>
                        <td class="py-3.5 px-4 text-xs font-bold text-slate-800">
                            {{ date('h:i A', strtotime($bs->start_time)) }} – {{ date('h:i A', strtotime($bs->end_time)) }}
                        </td>
                        <td class="py-3.5 px-4 text-xs text-slate-500">
                            {{ $bs->reason ?? 'Staff Lockout' }}
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <form action="{{ route('admin.blocked-slots.destroy', $bs->id) }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" onclick="return confirm('Remove this schedule lockout?')" class="text-rose-600 hover:text-rose-800 text-xs font-bold">
                                    Remove
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-400">
                            No active schedule lockouts found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4">
            {{ $blockedSlots->links() }}
        </div>
    </div>

</div>
@endsection
