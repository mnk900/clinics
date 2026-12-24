<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\EnquiryFollowup;
use App\Models\Inquiry;
use App\Models\Specialist;
use App\Models\User;
use Illuminate\Http\Request;

class EnquiryAdminController extends Controller
{
    private function isDoctorScoped(User $user): bool
    {
        return ! $user->hasAnyRole([
            'Super Administrator',
            'Super Admin',
            'Receptionist',
            'Appointment Coordinator',
            'International Patient Coordinator',
        ]) && $user->hasAnyRole(['Doctor/Clinician', 'Doctor']);
    }

    private function authorizeEnquiryScope(User $user, Inquiry $inquiry): void
    {
        if (! $this->isDoctorScoped($user)) {
            return;
        }

        $specId = $user->specialist?->id ?? -1;
        if ((int) $inquiry->assigned_clinician_id !== (int) $specId && (int) $inquiry->assigned_to !== (int) $user->id) {
            abort(403, 'This enquiry is not assigned to your clinical queue.');
        }
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $baseScope = Inquiry::query();

        if ($this->isDoctorScoped($user)) {
            $specId = $user->specialist?->id ?? -1;
            $baseScope->where(fn ($q) => $q->where('assigned_clinician_id', $specId)->orWhere('assigned_to', $user->id));
        }

        // Real DB summary metrics for the CRM header
        $summary = [
            'total' => (clone $baseScope)->count(),
            'new' => (clone $baseScope)->where('status', 'new')->count(),
            'pending' => (clone $baseScope)->whereIn('status', ['new', 'assigned', 'in_progress', 'awaiting_patient'])->count(),
            'due_followups' => (clone $baseScope)
                ->whereNotIn('status', ['converted', 'closed_lost'])
                ->whereNotNull('next_followup_at')
                ->where('next_followup_at', '<=', now()->endOfDay())
                ->count(),
            'converted' => (clone $baseScope)->where('status', 'converted')->count(),
        ];

        $query = (clone $baseScope)->with([
            'patient',
            'service',
            'assignee',
            'assignedClinician',
            'followups.actor',
        ]);

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('reference_no', 'like', "%{$term}%")
                    ->orWhere('patient_name', 'like', "%{$term}%")
                    ->orWhere('patient_phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhereHas('patient', function ($pq) use ($term) {
                        $pq->where('full_name', 'like', "%{$term}%")
                            ->orWhere('phone_e164', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%")
                            ->orWhere('mrn', 'like', "%{$term}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('enquiry_type')) {
            $query->where('enquiry_type', $request->input('enquiry_type'));
        }
        if ($request->filled('source_channel')) {
            $query->where('source_channel', $request->input('source_channel'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }
        if ($request->filled('assigned_to')) {
            if ($request->input('assigned_to') === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', $request->integer('assigned_to'));
            }
        }
        if ($request->filled('assigned_clinician_id')) {
            if ($request->input('assigned_clinician_id') === 'unassigned') {
                $query->whereNull('assigned_clinician_id');
            } else {
                $query->where('assigned_clinician_id', $request->integer('assigned_clinician_id'));
            }
        }
        if ($request->boolean('due')) {
            $query->whereNotIn('status', ['converted', 'closed_lost'])
                ->whereNotNull('next_followup_at')
                ->where('next_followup_at', '<=', now()->endOfDay());
        }

        $enquiries = $query->latest()->paginate(15)->withQueryString();
        $staffUsers = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $specialists = Specialist::where('is_active', true)->orderBy('name')->get(['id', 'name', 'title']);
        $statuses = Inquiry::STATUSES;

        return view('admin.enquiries.index', compact(
            'enquiries',
            'staffUsers',
            'specialists',
            'summary',
            'statuses'
        ));
    }

    public function show(Request $request, Inquiry $inquiry)
    {
        $this->authorizeEnquiryScope($request->user(), $inquiry);

        $inquiry->load([
            'patient',
            'service',
            'assignee',
            'assignedClinician',
            'convertedAppointment',
            'followups.actor',
            'statusHistories.actor',
        ]);

        AuditLogger::record('phi_viewed', $inquiry, null, ['reference_no' => $inquiry->reference_no]);

        $staffUsers = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $specialists = Specialist::where('is_active', true)->orderBy('name')->get(['id', 'name', 'title']);
        $statuses = Inquiry::STATUSES;

        return view('admin.enquiries.show', compact('inquiry', 'staffUsers', 'specialists', 'statuses'));
    }

    public function assign(Request $request, Inquiry $inquiry)
    {
        $validated = $request->validate([
            'assigned_to' => 'nullable|exists:users,id',
            'assigned_clinician_id' => 'nullable|exists:specialists,id',
            'priority' => 'nullable|in:low,normal,high,urgent',
            'note' => 'nullable|string|max:500',
        ]);

        if (empty($validated['assigned_to']) && empty($validated['assigned_clinician_id'])) {
            return back()->withErrors(['assigned_to' => 'Select at least a coordinator or a clinician to assign.']);
        }

        $coordinatorId = array_key_exists('assigned_to', $validated)
            ? ($validated['assigned_to'] ?: null)
            : $inquiry->assigned_to;
        $clinicianId = array_key_exists('assigned_clinician_id', $validated)
            ? ($validated['assigned_clinician_id'] ?: null)
            : $inquiry->assigned_clinician_id;

        $inquiry->update([
            'assigned_to' => $coordinatorId,
            'assigned_clinician_id' => $clinicianId,
            'priority' => ($validated['priority'] ?? null) ?: $inquiry->priority,
            'updated_by' => $request->user()->id,
        ]);

        $coordName = $coordinatorId ? User::find($coordinatorId)?->name : 'Unassigned';
        $clinicianName = $clinicianId ? Specialist::find($clinicianId)?->name : 'Unassigned';
        $historyNote = trim(
            "Coordinator: {$coordName} | Clinician: {$clinicianName}"
            .(($validated['note'] ?? null) ? ' — '.$validated['note'] : '')
        );

        $nextStatus = $inquiry->status === 'new' ? 'assigned' : $inquiry->status;
        $inquiry->recordStatusChange($nextStatus, $request->user()->id, $historyNote);

        AuditLogger::record('enquiry_assigned', $inquiry, null, [
            'assigned_to' => $coordinatorId,
            'assigned_clinician_id' => $clinicianId,
            'priority' => $inquiry->priority,
        ]);

        return back()->with('success', "Enquiry {$inquiry->reference_no} assignment updated.");
    }

    public function updateStatus(Request $request, Inquiry $inquiry)
    {
        $this->authorizeEnquiryScope($request->user(), $inquiry);

        $validated = $request->validate([
            'status' => 'required|in:new,assigned,in_progress,awaiting_patient,converted,closed_lost',
            'priority' => 'nullable|in:low,normal,high,urgent',
            'next_followup_at' => 'nullable|date',
            'note' => 'nullable|string|max:1000',
        ]);

        $updates = [
            'updated_by' => $request->user()->id,
        ];
        if (! empty($validated['priority'])) {
            $updates['priority'] = $validated['priority'];
        }
        if (array_key_exists('next_followup_at', $validated)) {
            $updates['next_followup_at'] = ($validated['next_followup_at'] ?? null) ?: null;
        }
        if ($validated['status'] !== 'new' && ! $inquiry->first_responded_at) {
            $updates['first_responded_at'] = now();
        }
        $inquiry->update($updates);

        $inquiry->recordStatusChange(
            $validated['status'],
            $request->user()->id,
            ($validated['note'] ?? null) ?: 'Status updated via Enquiry CRM'
        );

        AuditLogger::record('enquiry_status_updated', $inquiry, null, [
            'status' => $validated['status'],
            'next_followup_at' => $validated['next_followup_at'] ?? null,
        ]);

        return back()->with('success', "Enquiry {$inquiry->reference_no} status updated to ".strtoupper(str_replace('_', ' ', $validated['status'])).'.');
    }

    public function addFollowup(Request $request, Inquiry $inquiry)
    {
        $this->authorizeEnquiryScope($request->user(), $inquiry);

        $validated = $request->validate([
            'channel' => 'required|in:phone,whatsapp,email,in_person,internal_note',
            'summary' => 'required|string|max:2000',
            'status' => 'nullable|in:new,assigned,in_progress,awaiting_patient,converted,closed_lost',
            'next_action_at' => 'nullable|date',
        ]);

        $nextActionAt = ($validated['next_action_at'] ?? null) ?: null;

        EnquiryFollowup::create([
            'enquiry_id' => $inquiry->id,
            'actor_id' => $request->user()->id,
            'channel' => $validated['channel'],
            'summary_enc' => $validated['summary'],
            'next_action_at' => $nextActionAt,
        ]);

        $updates = [
            'updated_by' => $request->user()->id,
        ];
        if ($validated['channel'] !== 'internal_note' && ! $inquiry->first_responded_at) {
            $updates['first_responded_at'] = now();
        }
        if ($nextActionAt) {
            $updates['next_followup_at'] = $nextActionAt;
        }
        $inquiry->update($updates);

        $targetStatus = ($validated['status'] ?? null) ?: $inquiry->status;
        if ($targetStatus !== $inquiry->status) {
            $inquiry->recordStatusChange(
                $targetStatus,
                $request->user()->id,
                'Updated during '.str_replace('_', ' ', $validated['channel']).' log'
            );
        }

        AuditLogger::record('enquiry_followup_added', $inquiry, null, [
            'status' => $targetStatus,
            'channel' => $validated['channel'],
            'next_action_at' => $nextActionAt,
        ]);

        $label = $validated['channel'] === 'internal_note' ? 'Internal note saved.' : 'Communication history and follow-up recorded.';

        return back()->with('success', $label);
    }
}
