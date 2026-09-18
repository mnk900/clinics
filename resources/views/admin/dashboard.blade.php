@extends('layouts.admin')

@section('title', 'Desk Dashboard & Daily Queue')

@section('content')
<div class="space-y-8">
    
    <!-- Top Metrics Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-400 uppercase">Today's Patient Queue</span>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-1">{{ $stats['today_queue'] }}</h3>
                <span class="text-xs text-red-700 font-semibold mt-1 inline-block">Scheduled for today</span>
            </div>
            <div class="w-12 h-12 bg-red-50 text-red-700 rounded-2xl flex items-center justify-center">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-400 uppercase">Pending Review</span>
                <h3 class="text-3xl font-extrabold text-amber-600 mt-1">{{ $stats['pending_count'] }}</h3>
                <span class="text-xs text-slate-400 mt-1 inline-block">Awaiting reception call</span>
            </div>
            <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-2xl flex items-center justify-center">
                <i data-lucide="clock" class="w-6 h-6"></i>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-400 uppercase">Confirmed Appointments</span>
                <h3 class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $stats['confirmed_count'] }}</h3>
                <span class="text-xs text-emerald-600 font-semibold mt-1 inline-block">Active priority slots</span>
            </div>
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center">
                <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-bold text-slate-400 uppercase">Completed Consultations</span>
                <h3 class="text-3xl font-extrabold text-slate-900 mt-1">{{ $stats['completed_count'] }}</h3>
                <span class="text-xs text-slate-400 mt-1 inline-block">Total served</span>
            </div>
            <div class="w-12 h-12 bg-slate-100 text-slate-700 rounded-2xl flex items-center justify-center">
                <i data-lucide="award" class="w-6 h-6"></i>
            </div>
        </div>

    </div>

    <!-- Today's Queue Section -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b border-slate-100 pb-4 gap-4">
            <div>
                <h3 class="text-lg font-bold text-slate-900 font-heading">Today's Operational Queue</h3>
                <p class="text-xs text-slate-500">Live schedule for {{ date('l, M d, Y') }}</p>
            </div>
            <a href="{{ route('admin.appointments.index') }}" class="bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs py-2.5 px-4 rounded-xl transition">
                View All Appointments Matrix
            </a>
        </div>

        @if($todayAppointments->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700">
                <thead class="bg-slate-50 text-xs uppercase font-bold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Time Slot</th>
                        <th class="py-3 px-4">Ref Code</th>
                        <th class="py-3 px-4">Patient Details</th>
                        <th class="py-3 px-4">Procedure</th>
                        <th class="py-3 px-4">Specialist</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @foreach($todayAppointments as $apt)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-4 px-4 font-bold text-slate-900">
                            {{ date('h:i A', strtotime($apt->appointment_time_slot)) }}
                        </td>
                        <td class="py-4 px-4 font-mono text-xs font-bold text-red-700">
                            {{ $apt->reference_no }}
                        </td>
                        <td class="py-4 px-4">
                            <div class="font-bold text-slate-900">{{ $apt->patient_name }}</div>
                            <div class="text-xs text-slate-500">{{ $apt->patient_phone }}</div>
                        </td>
                        <td class="py-4 px-4 font-semibold text-slate-800">
                            {{ $apt->service ? $apt->service->title : 'N/A' }}
                        </td>
                        <td class="py-4 px-4 text-slate-600 text-xs">
                            {{ $apt->specialist ? $apt->specialist->name : 'Next Available' }}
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
                                <select name="status" onchange="this.form.submit()" class="bg-slate-100 border border-slate-300 text-xs font-bold rounded-lg px-2.5 py-1.5 focus:ring-2 focus:ring-red-600">
                                    <option value="pending" {{ $apt->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="confirmed" {{ $apt->status == 'confirmed' ? 'selected' : '' }}>Confirm</option>
                                    <option value="completed" {{ $apt->status == 'completed' ? 'selected' : '' }}>Complete</option>
                                    <option value="cancelled" {{ $apt->status == 'cancelled' ? 'selected' : '' }}>Cancel</option>
                                    <option value="no_show" {{ $apt->status == 'no_show' ? 'selected' : '' }}>No Show</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="text-center py-12 text-slate-400">
            <i data-lucide="calendar" class="w-12 h-12 mx-auto text-slate-300 mb-2"></i>
            <p>No appointments booked for today yet.</p>
        </div>
        @endif
    </div>

</div>
@endsection
