<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\MediaUploadService;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use Illuminate\Http\Request;

class ClinicSettingAdminController extends Controller
{
    public function __construct(
        private readonly MediaUploadService $media
    ) {}

    public function index()
    {
        $settings = ClinicSetting::allCached();
        $branch = Branch::defaultBranch();
        $hours = ClinicHour::when($branch, fn ($q) => $q->where('branch_id', $branch->id))
            ->orderBy('day_of_week')
            ->get();

        return view('admin.settings.index', compact('settings', 'hours', 'branch'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'site_logo_file' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'site_tagline' => 'required|string|max:191',
            'phone_mobile' => 'required|string|max:30',
            'phone_whatsapp' => 'required|string|max:30',
            'phone_landline' => 'nullable|string|max:30',
            'clinic_email' => 'required|email|max:191',
            'address_street' => 'required|string|max:500',
            'google_maps_embed' => ['required', 'url', 'regex:/^https:\/\/(www\.google\.com\/maps\/embed|maps\.google\.com\/maps)/i'],
            'usd_to_pkr_rate' => 'nullable|numeric|min:1',
            'gbp_to_pkr_rate' => 'nullable|numeric|min:1',
            'aed_to_pkr_rate' => 'nullable|numeric|min:1',
            'robots_txt' => 'nullable|string|max:4000',
            'ga4_measurement_id' => ['nullable', 'string', 'max:32', 'regex:/^G-[A-Z0-9]{4,20}$/i'],
            'cdn_asset_base_url' => ['nullable', 'url', 'max:255', 'regex:/^https:\/\//i'],
            'verified_same_as_urls' => [
                'nullable',
                'string',
                'max:3000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }
                    $lines = preg_split('/[\r\n,]+/', (string) $value) ?: [];
                    foreach ($lines as $line) {
                        $url = trim($line);
                        if ($url === '') {
                            continue;
                        }
                        if (! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with(strtolower($url), 'https://')) {
                            $fail("Each verified external profile URL must be a valid HTTPS URL (invalid: {$url}).");
                            return;
                        }
                    }
                },
            ],
        ]);

        $userId = $request->user()->id;

        if ($request->hasFile('site_logo_file')) {
            $oldLogo = ClinicSetting::getValue('site_logo');
            $newLogo = $this->media->storePublicImage($request->file('site_logo_file'), 'settings', $oldLogo);
            ClinicSetting::setValue('site_logo', $newLogo, $userId);
        }

        // Normalize WhatsApp to digits-only so wa.me never breaks
        $validated['phone_whatsapp'] = ClinicSetting::whatsappDigits($validated['phone_whatsapp']);
        // Keep legacy email_primary synced with clinic_email
        $validated['email_primary'] = $validated['clinic_email'];

        unset($validated['site_logo_file']);

        foreach ($validated as $key => $value) {
            if (! in_array($key, ClinicSetting::ALLOWED_KEYS, true)) {
                continue;
            }
            ClinicSetting::setValue($key, $value !== null ? (string) $value : null, $userId);
        }

        // Sync default branch record as well
        if ($branch = Branch::defaultBranch()) {
            $branch->update([
                'address' => $validated['address_street'],
                'google_maps_embed_url' => $validated['google_maps_embed'],
                'primary_phone_e164' => $validated['phone_mobile'],
                'whatsapp_phone_e164' => '+' . $validated['phone_whatsapp'],
                'landline' => $validated['phone_landline'] ?? null,
                'email' => $validated['clinic_email'],
            ]);
        }

        if (array_key_exists('robots_txt', $validated) && $validated['robots_txt'] !== null) {
            @file_put_contents(public_path('robots.txt'), trim($validated['robots_txt']) . "\n");
        }

        AuditLogger::record('settings_updated', null, null, array_keys($validated));

        return back()->with('success', 'Clinic brand identity, contact settings, and exchange rates updated securely.');
    }

    public function updateHours(Request $request)
    {
        $validated = $request->validate([
            'hours' => 'required|array',
            'hours.*.open_time' => 'required|date_format:H:i',
            'hours.*.close_time' => 'required|date_format:H:i',
            'hours.*.is_closed' => 'nullable|boolean',
        ]);

        $branch = Branch::defaultBranch();

        foreach ($validated['hours'] as $day => $row) {
            $dayInt = (int) $day;
            if ($dayInt < 0 || $dayInt > 6) {
                continue;
            }
            ClinicHour::updateOrCreate(
                ['branch_id' => $branch?->id, 'day_of_week' => $dayInt],
                [
                    'open_time' => $row['open_time'] . ':00',
                    'close_time' => $row['close_time'] . ':00',
                    'is_closed' => ! empty($row['is_closed']),
                ]
            );
        }

        ClinicHour::flushCache($branch?->id);
        $summary = ClinicHour::summary($branch?->id);
        ClinicSetting::setValue('operating_hours_weekdays', $summary['open_summary'], $request->user()->id);
        ClinicSetting::setValue('operating_hours_sunday', $summary['closed_summary'], $request->user()->id);

        AuditLogger::record('clinic_hours_updated', $branch, null, $summary);

        return back()->with('success', 'Clinic operating hours updated across booking engine, website, and structured SEO data.');
    }
}
