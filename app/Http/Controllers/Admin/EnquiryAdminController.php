<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\EnquiryFollowup;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Http\Request;

class EnquiryAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Inquiry::with(['patient', 'service', 'assignee', 'followups.actor']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('enquiry_type')) {
            $query->where('enquiry_type', $request->input('enquiry_type'));
        }
        if ($request->filled('source_channel')) {
            $query->where('source_channel', $request->input('source_channel'));
        }

        $enquiries = $query->latest()->paginate(15)->withQueryString();
        $staffUsers = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('admin.enquiries.index', compact('enquiries', 'staffUsers'));
    }

    public function assign(Request $request, Inquiry $inquiry)
    {
        $validated = $request->validate([
            'assigned_to' => 'required|exists:users,id',
            'priority' => 'nullable|in:low,normal,high,urgent',
        ]);

        $inquiry->update([
            'assigned_to' => $validated['assigned_to'],
            'priority' => $validated['priority'] ?? $inquiry->priority,
            'status' => $inquiry->status === 'new' ? 'assigned' : $inquiry->status,
            'updated_by' => $request->user()->id,
        ]);

        AuditLogger::record('enquiry_assigned', $inquiry, null, $validated);

        return back()->with('success', "Enquiry {$inquiry->reference_no} assigned cleanly.");
    }

    public function addFollowup(Request $request, Inquiry $inquiry)
    {
        $validated = $request->validate([
            'channel' => 'required|in:phone,whatsapp,email,in_person,internal_note',
            'summary' => 'required|string|max:2000',
            'status' => 'required|in:assigned,in_progress,awaiting_patient,converted,closed_lost',
            'next_action_at' => 'nullable|date',
        ]);

        EnquiryFollowup::create([
            'enquiry_id' => $inquiry->id,
            'actor_id' => $request->user()->id,
            'channel' => $validated['channel'],
            'summary_enc' => $validated['summary'],
            'next_action_at' => $validated['next_action_at'] ?? null,
        ]);

        $inquiry->update([
            'status' => $validated['status'],
            'first_responded_at' => $inquiry->first_responded_at ?? now(),
            'next_followup_at' => $validated['next_action_at'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        AuditLogger::record('enquiry_followup_added', $inquiry, null, ['status' => $validated['status'], 'channel' => $validated['channel']]);

        return back()->with('success', 'Follow-up recorded and enquiry status updated.');
    }
}
