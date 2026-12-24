<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use Illuminate\Http\Request;

class NotificationAdminController extends Controller
{
    public function index()
    {
        $templates = NotificationTemplate::orderBy('code')->get();
        $logs = NotificationLog::with('template')->latest()->paginate(20);

        return view('admin.notifications.index', compact('templates', 'logs'));
    }

    public function updateTemplate(Request $request, NotificationTemplate $template)
    {
        $validated = $request->validate([
            'subject' => 'nullable|string|max:191',
            'body_template' => 'required|string|max:3000',
            'is_active' => 'nullable|boolean',
        ]);

        $template->update([
            'subject' => $validated['subject'] ?? $template->subject,
            'body_template' => $validated['body_template'],
            'is_active' => $request->boolean('is_active'),
            'updated_by' => $request->user()->id,
        ]);

        AuditLogger::record('notification_template_updated', $template);

        return back()->with('success', "Template '{$template->code}' updated.");
    }
}
