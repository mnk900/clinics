<?php

namespace Tests\Feature;

use App\Domain\Notifications\NotificationDispatchService;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\ClinicSetting;
use App\Models\Inquiry;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Patient;
use App\Models\SeoRedirect;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeoAnalyticsPerformanceNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeAdmin(): User
    {
        $u = User::create([
            'name' => 'SEO Admin',
            'email' => 'seoadmin@maxcare.test',
            'password' => Hash::make('StrongPass!2026#'),
            'is_active' => true,
        ]);
        $u->assignRole('Super Administrator');

        return $u;
    }

    public function test_seo_redirect_management_301_hit_counting_and_loop_protection(): void
    {
        $admin = $this->makeAdmin();

        // Self-redirect loop is rejected
        $this->actingAs($admin)->post('/admin/cms/redirects', [
            'source_path' => '/dental-care',
            'target_url' => '/dental-care',
            'status_code' => 301,
        ])->assertSessionHasErrors('target_url');

        // Valid 301 redirect saved & enforced cleanly
        $this->actingAs($admin)->post('/admin/cms/redirects', [
            'source_path' => '/legacy-dentist-page',
            'target_url' => '/dental-care',
            'status_code' => 301,
        ])->assertRedirect();

        $res = $this->get('/legacy-dentist-page');
        $res->assertStatus(301)->assertRedirect('/dental-care');

        $rule = SeoRedirect::where('source_path', '/legacy-dentist-page')->firstOrFail();
        $this->assertSame(1, (int) $rule->hit_count);
    }

    public function test_local_seo_rawalpindi_targets_and_sitemap_caching_headers(): void
    {
        ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care', 'description' => 'Dental surgery & implants.', 'is_active' => true]);
        ServiceCategory::create(['title' => 'Aesthetics & Dermatology', 'slug' => 'aesthetics-dermatology', 'description' => 'Clinical dermatology & skin care.', 'is_active' => true]);
        ServiceCategory::create(['title' => 'Hair Restoration', 'slug' => 'hair-restoration', 'description' => 'Hair transplant & scalp care.', 'is_active' => true]);

        $this->get('/')->assertStatus(200)
            ->assertSee('Dentist, Dental Clinic, Dermatology &amp; Hair Transplant in Rawalpindi', false);

        $this->get('/dental-care')->assertStatus(200)
            ->assertSee('Dentist &amp; Dental Clinic in Rawalpindi | Dental Implants Rawalpindi', false);

        $this->get('/aesthetics-dermatology')->assertStatus(200)
            ->assertSee('Dermatology &amp; Aesthetic Clinic in Rawalpindi', false);

        $this->get('/hair-restoration')->assertStatus(200)
            ->assertSee('Hair Transplant &amp; Hair Restoration Clinic in Rawalpindi', false);

        $sitemap = $this->get('/sitemap.xml')->assertStatus(200);
        $this->assertStringContainsString('max-age=300', (string) $sitemap->headers->get('Cache-Control'));
    }

    public function test_privacy_safe_ga4_analytics_configuration_and_zero_pii_event_tracking(): void
    {
        ClinicSetting::setValue('ga4_measurement_id', 'G-TESTMAXCARE1');

        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TESTMAXCARE1', false)
            ->assertSee('anonymize_ip: true', false)
            ->assertSee('allow_ad_personalization_signals: false', false)
            ->assertSee('maxcare-analytics', false);

        // Verify analytics JS includes PII scrubber and all 7 required event names
        $js = file_get_contents(public_path('js/maxcare-analytics.js'));
        $this->assertIsString($js);
        foreach ([
            'phone_click',
            'whatsapp_click',
            'appointment_request',
            'enquiry_submitted',
            'international_quote_request',
            'treatment_page_engagement',
            'camp_registration',
            'sanitizePayload',
        ] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }

        // Minification command succeeds and creates .min assets
        Artisan::call('maxcare:minify-assets');
        $this->assertFileExists(public_path('css/maxcare-design-system.min.css'));
        $this->assertFileExists(public_path('js/maxcare-analytics.min.js'));
        $this->assertFileExists(public_path('js/maxcare-webmcp.min.js'));
    }

    public function test_reusable_multichannel_notifications_all_9_templates_phi_scrubbing_and_reminders(): void
    {
        // All 9 required templates are seeded
        $requiredCodes = [
            'appointment_received',
            'appointment_confirmed',
            'appointment_rescheduled',
            'international_enquiry_ack',
            'international_quotation_sent',
            'camp_registration_pass',
            'camp_reminder',
            'camp_checkin_ack',
            'followup_reminder',
        ];
        foreach ($requiredCodes as $code) {
            $this->assertTrue(NotificationTemplate::where('code', $code)->exists(), "Missing notification template: {$code}");
        }

        $dispatcher = app(NotificationDispatchService::class);

        // PHI scrubbing guard strips sensitive medical fields & clinical phrases
        $sanitized = $dispatcher->sanitizeVariables([
            'patient_name' => 'Amina',
            'diagnosis' => 'Severe periodontal infection',
            'medical_history' => 'Type 2 diabetes',
        ]);
        $this->assertSame('[Confidential — Discuss in Clinic]', $sanitized['diagnosis']);
        $this->assertSame('[Confidential — Discuss in Clinic]', $sanitized['medical_history']);

        $scrubbedText = $dispatcher->stripSensitiveMedicalText('Hello Amina. Diagnosis: Acute Pulpitis. Visit tomorrow.');
        $this->assertStringNotContainsString('Acute Pulpitis', $scrubbedText);

        // Multi-channel delivery across Email, WhatsApp, and SMS logs masked recipients & status
        $logs = $dispatcher->sendMultiChannel('appointment_confirmed', [
            'email' => 'amina.patient@example.test',
            'whatsapp' => '+923001234567',
            'sms' => '+923001234567',
        ], [
            'patient_name' => 'Amina',
            'reference_no' => 'APT-NOTIF-1',
            'specialist_name' => 'Dr. Farhan',
            'date' => 'Mon, Dec 28, 2026',
            'time' => '11:00 AM',
        ]);

        $this->assertSame('sent', $logs['email']->status);
        $this->assertSame('sent', $logs['whatsapp']->status);
        $this->assertSame('sent', $logs['sms']->status);
        $this->assertStringContainsString('***', $logs['email']->recipient_masked);
        $this->assertStringNotContainsString('amina.patient@example.test', $logs['email']->recipient_masked);

        // Channel toggle disables SMS cleanly and logs skipped_disabled
        ClinicSetting::setValue('notif_sms_enabled', '0');
        $skipped = $dispatcher->send('camp_checkin_ack', '+923001234567', ['patient_name' => 'Amina', 'registration_no' => 'CR-1', 'camp_title' => 'Camp'], null, null, 'sms');
        $this->assertSame('skipped_disabled', $skipped->status);
        ClinicSetting::setValue('notif_sms_enabled', '1');

        // Scheduled reminder command dispatches camp_reminder + followup_reminder
        $patient = Patient::create(['mrn' => 'MC-2026-REM-1', 'full_name' => 'Usman Ali', 'phone_e164' => '+923005554433']);
        $camp = Camp::create([
            'code' => 'CMP-REM-1',
            'slug' => 'camp-reminder-test',
            'title' => 'Tomorrow Dental Camp',
            'camp_type' => 'dental',
            'venue_name' => 'Town Hall',
            'venue_address' => '4th Road',
            'city' => 'Rawalpindi',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'public_qr_token' => 'tok-rem-1',
            'status' => 'published',
        ]);
        CampRegistration::create([
            'camp_id' => $camp->id,
            'patient_id' => $patient->id,
            'registration_no' => 'CR-REM-01',
            'registration_source' => 'qr_advance',
            'status' => 'registered',
        ]);
        Inquiry::create([
            'reference_no' => 'ENQ-REM-01',
            'patient_id' => $patient->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'status' => 'in_progress',
            'next_followup_at' => now(),
        ]);

        $beforeCount = NotificationLog::count();
        Artisan::call('maxcare:send-reminders');
        $this->assertSame($beforeCount + 2, NotificationLog::count());
    }
}
