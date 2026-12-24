<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BlockedSlot;
use App\Models\Branch;
use App\Models\Specialist;
use Illuminate\Http\Request;

class BlockedSlotAdminController extends Controller
{
    public function index()
    {
        $blockedSlots = BlockedSlot::with('specialist')->orderBy('date', 'desc')->paginate(15);
        $specialists = Specialist::where('is_active', true)->orderBy('name')->get();

        return view('admin.blocked_slots.index', compact('blockedSlots', 'specialists'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'specialist_id' => 'nullable|exists:specialists,id',
            'date' => 'required|date',
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => 'nullable|string|max:255',
        ]);

        $branch = Branch::defaultBranch();
        $slot = BlockedSlot::create([
            'branch_id' => $branch?->id,
            'specialist_id' => $validated['specialist_id'] ?? null,
            'date' => $validated['date'],
            'start_time' => $validated['start_time'] . ':00',
            'end_time' => $validated['end_time'] . ':00',
            'reason' => $validated['reason'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        // Check for conflicting existing active appointments to alert staff
        $conflicts = Appointment::whereDate('appointment_date', $validated['date'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->when($validated['specialist_id'] ?? null, fn ($q, $sid) => $q->where('specialist_id', $sid))
            ->where('start_time', '<', $slot->end_time)
            ->where('end_time', '>', $slot->start_time)
            ->count();

        AuditLogger::record('blocked_slot_created', $slot, null, $validated);

        $msg = 'Time slot / leave lockout registered successfully.';
        if ($conflicts > 0) {
            $msg .= " Warning: {$conflicts} existing active appointment(s) overlap this window—please notify/reschedule affected patients.";
        }

        return back()->with('success', $msg);
    }

    public function destroy(BlockedSlot $blockedSlot)
    {
        AuditLogger::record('blocked_slot_deleted', $blockedSlot);
        $blockedSlot->delete();

        return back()->with('success', 'Lockout slot removed.');
    }
}
