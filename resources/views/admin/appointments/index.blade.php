@extends('layouts.admin')

@section('title', 'Appointment Matrix & Patient Registers')

@section('content')
<div class="space-y-6">
    
    <!-- Top Filter Bar & Export -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-slate-100 pb-4 gap-4">
            <div>
                <h3 class="text-lg font-bold text-slate-900 font-heading">Appointments Directory</h3>
                <p class="text-xs text-slate-500">Filter patient schedules, update statuses, or export daily registers to Excel/CSV.</p>
            </div>
            <a href="{{ route('admin.appointments.export', request()->query()) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs py-2.5 px-5 rounded-xl shadow-md transition flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Export to Excel/CSV
            </a>
        </div>

        <form action="{{ route('admin.appointments.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Filter Date</label>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Status</label>
                <select name="status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    <option value="no_show" {{ request('status') == 'no_show' ? 'selected' : '' }}>No Show</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Search Patient / Ref</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, Phone, or MCC-..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm py-2 px-4 rounded-xl transition">Apply Filter</button>
                <a href="{{ route('admin.appointments.index') }}" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs py-2.5 px-3 rounded-xl transition">Reset</a>
            </div>
        </form>
    </div>

    <!-- Appointments Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50 text-xs uppercase font-bold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Ref Code</th>
                        <th class="py-3.5 px-4">Patient Info</th>
                        <th class="py-3.5 px-4">Procedure</th>
                        <th class="py-3.5 px-4">Doctor</th>
                        <th class="py-3.5 px-4">Scheduled Date</th>
                        <th class="py-3.5 px-4">Time Slot</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4 text-right">Update Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse($appointments as $apt)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-4 px-4 font-mono text-xs font-bold text-teal-700">
                            {{ $apt->reference_no }}
                        </td>
                        <td class="py-4 px-4">
                            <div class="font-bold text-slate-900">{{ $apt->patient_name }}</div>
                            <div class="text-xs text-slate-500">{{ $apt->patient_phone }}</div>
                            <div class="text-[11px] text-slate-400">{{ $apt->patient_email }}</div>
                        </td>
                        <td class="py-4 px-4 font-semibold text-slate-800">
                            {{ $apt->service ? $apt->service->title : 'N/A' }}
                        </td>
                        <td class="py-4 px-4 text-slate-600 text-xs">
                            {{ $apt->specialist ? $apt->specialist->name : 'Next Available' }}
                        </td>
                        <td class="py-4 px-4 text-slate-800 text-xs font-bold">
                            {{ date('D, M d, Y', strtotime($apt->appointment_date)) }}
                        </td>
                        <td class="py-4 px-4 text-slate-900 font-bold text-xs">
                            {{ date('h:i A', strtotime($apt->appointment_time_slot)) }}
                        </td>
                        <td class="py-4 px-4">
                            @if($apt->status == 'confirmed')
                                <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-3 py-1 rounded-full">CONFIRMED</span>
                            @elseif($apt->status == 'pending')
                                <span class="bg-amber-100 text-amber-800 text-xs font-bold px-3 py-1 rounded-full">PENDING</span>
                            @elseif($apt->status == 'completed')
                                <span class="bg-slate-200 text-slate-800 text-xs font-bold px-3 py-1 rounded-full">COMPLETED</span>
                            @else
                                <span class="bg-rose-100 text-rose-800 text-xs font-bold px-3 py-1 rounded-full">{{ strtoupper($apt->status) }}</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-right">
                            <form action="{{ route('admin.appointments.status', $apt->id) }}" method="POST" class="inline-flex">
                                @csrf
                                <select name="status" onchange="this.form.submit()" class="bg-slate-100 border border-slate-300 text-xs font-bold rounded-lg px-2.5 py-1.5 focus:ring-2 focus:ring-teal-500">
                                    <option value="pending" {{ $apt->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="confirmed" {{ $apt->status == 'confirmed' ? 'selected' : '' }}>Confirm</option>
                                    <option value="completed" {{ $apt->status == 'completed' ? 'selected' : '' }}>Complete</option>
                                    <option value="cancelled" {{ $apt->status == 'cancelled' ? 'selected' : '' }}>Cancel</option>
                                    <option value="no_show" {{ $apt->status == 'no_show' ? 'selected' : '' }}>No Show</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400">
                            No appointment records matching criteria.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $appointments->links() }}
        </div>
    </div>

</div>
@endsection
