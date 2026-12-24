<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Notifications\NotificationDispatchService;
use App\Http\Controllers\Controller;
use App\Models\ClinicSetting;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use Illuminate\Http\Request;

class NotificationAdminController extends Controller
{
    public function index(Request $request, NotificationDispatchService $dispatcher)
    {
        $templates = NotificationTemplate::orderBy('code')->get();

        $logQuery = NotificationLog::with('template')->latest();
        if ($request->filled('channel')) {
            $logQuery->where('channel', $request->input('channel'));
        }
        if ($request->filled('status')) {
            $logQuery->where('status', $request->input('status'));
        }
        $logs = $logQuery->paginate(20)->withQueryString();

        $channels = [
            'email' => $dispatcher->isChannelEnabled('email'),
            'whatsapp' => $dispatcher->isChannelEnabled('whatsapp'),
            'sms' => $dispatcher->isChannelEnabled('sms'),
        ];

        return view('admin.notifications.index', compact('templates', 'logs', 'channels'));
    }

    public function updateChannels(Request $request)
    {
        $userId = $request->user()->id;
        ClinicSetting::setValue('notif_email_enabled', $request->boolean('notif_email_enabled') ? '1' : '0', $userId);
        ClinicSetting::setValue('notif_whatsapp_enabled', $request->boolean('notif_whatsapp_enabled') ? '1' : '0', $userId);
        ClinicSetting::setValue('notif_sms_enabled', $request->boolean('notif_sms_enabled') ? '1' : '0', $userId);

        AuditLogger::record('notification_channels_updated', null, null, [
            'email' => $request->boolean('notif_email_enabled'),
            'whatsapp' => $request->boolean('notif_whatsapp_enabled'),
            'sms' => $request->boolean('notif_sms_enabled'),
        ]);

        return back()->with('success', 'Notification channel configuration saved.');
    }

    public function updateTemplate(Request $request, NotificationTemplate $template)
    {
        $validated = $request->validate([
            'channel' => 'nullable|in:email,whatsapp,sms',
            'subject' => 'nullable|string|max:191',
            'body_template' => 'required|string|max:3000',
            'is_active' => 'nullable|boolean',
        ]);

        $template->update([
            'channel' => $validated['channel'] ?? $template->channel,
            'subject' => $validated['subject'] ?? $template->subject,
            'body_template' => $validated['body_template'],
            'is_active' => $request->boolean('is_active'),
            'updated_by' => $request->user()->id,
        ]);

        AuditLogger::record('notification_template_updated', $template, null, ['code' => $template->code, 'channel' => $template->channel]);

        return back()->with('success', "Template '{$template->code}' updated.");
    }
}
