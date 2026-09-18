<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedSlot;
use App\Models\Specialist;
use Illuminate\Http\Request;

class BlockedSlotAdminController extends Controller
{
    public function index()
    {
        $blockedSlots = BlockedSlot::with('specialist')->orderBy('date', 'desc')->paginate(15);
        $specialists = Specialist::where('is_active', true)->get();

        return view('admin.blocked_slots.index', compact('blockedSlots', 'specialists'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'specialist_id' => 'nullable|exists:specialists,id',
            'date' => 'required|date',
            'start_time' => 'required|string',
            'end_time' => 'required|string',
            'reason' => 'nullable|string|max:255',
        ]);

        BlockedSlot::create($validated);

        return back()->with('success', 'Time slot / leave lockout successfully registered.');
    }

    public function destroy(BlockedSlot $blockedSlot)
    {
        $blockedSlot->delete();

        return back()->with('success', 'Lockout slot removed.');
    }
}
