<?php

namespace Tests\Feature;

use App\Domain\CheckIn\QrTokenService;
use App\Domain\Governance\CsvSanitizer;
use App\Domain\International\QuotationService;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\CampStaffAssignment;
use App\Models\InternationalCase;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformSecurityAndWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::create([
            'name' => $role . ' User',
            'email' => $email,
            'password' => Hash::make('StrongPass!2026#'),
            'is_active' => true,
        ]);
        $user->assignRole($role);
        return $user;
    }

    public function test_login_hides_default_credentials_and_sets_security_headers(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertDontSee('Default Demo Accounts');
        $response->assertDontSee('admin@maxcareclinics.pk / password');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_rbac_strictly_denies_clinical_phi_to_marketing_and_website_admin(): void
    {
        $marketing = $this->createUserWithRole('Marketing Manager', 'mkt@maxcareclinics.pk');
        $webAdmin = $this->createUserWithRole('Website Administrator', 'web@maxcareclinics.pk');
        $reporting = $this->createUserWithRole('Reporting Officer', 'rep@maxcareclinics.pk');
        $patientUser = $this->createUserWithRole('Patient', 'pat@example.com');

        // Marketing Manager: allowed on reports/CMS, STRICTLY DENIED clinical PHI & audit logs
        $this->actingAs($marketing)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($marketing)->get('/admin/cms')->assertStatus(200);
        $this->actingAs($marketing)->get('/admin/patients')->assertStatus(403);
        $this->actingAs($marketing)->get('/admin/appointments')->assertStatus(403);
        $this->actingAs($marketing)->get('/admin/international')->assertStatus(403);
        $this->actingAs($marketing)->get('/admin/audit-logs')->assertStatus(403);
        $this->actingAs($marketing)->get('/admin/users')->assertStatus(403);

        // Website Administrator: denied clinical PHI
        $this->actingAs($webAdmin)->get('/admin/patients')->assertStatus(403);
        $this->actingAs($webAdmin)->get('/admin/appointments')->assertStatus(403);
        $this->actingAs($webAdmin)->get('/admin/users')->assertStatus(403);

        // Reporting Officer: read-only reports & audit logs, denied mutations/PHI directory
        $this->actingAs($reporting)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($reporting)->get('/admin/audit-logs')->assertStatus(200);
        $this->actingAs($reporting)->get('/admin/patients')->assertStatus(403);
        $this->actingAs($reporting)->get('/admin/users')->assertStatus(403);

        // Patient role: denied entire /admin desk
        $this->actingAs($patientUser)->get('/admin')->assertStatus(403);
    }

    public function test_csv_formula_injection_sanitizer_neutralizes_payloads(): void
    {
        $this->assertSame("'=HYPERLINK(\"http://evil\")", CsvSanitizer::cell('=HYPERLINK("http://evil")'));
        $this->assertSame("'+cmd|' /C calc'!A0", CsvSanitizer::cell("+cmd|' /C calc'!A0"));
        $this->assertSame("'-2+3", CsvSanitizer::cell('-2+3'));
        $this->assertSame("'@SUM(A1:A2)", CsvSanitizer::cell('@SUM(A1:A2)'));
        $this->assertSame('Safe Name', CsvSanitizer::cell('Safe Name'));
    }

    public function test_zero_price_service_renders_consultation_required_never_pkr_0(): void
    {
        $cat = ServiceCategory::create(['title' => 'Dental', 'slug' => 'dental', 'is_active' => true]);
        $srv = Service::create([
            'category_id' => $cat->id,
            'title' => 'Surgical Assessment',
            'slug' => 'surgical-assessment',
            'short_description' => 'Assessment',
            'duration_minutes' => 30,
            'price_type' => 'consultation_required',
            'starting_price' => 0,
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $this->assertSame('Price on Consultation', $srv->formattedPrice());
        $this->get('/services')->assertStatus(200)->assertSee('Price on Consultation')->assertDontSee('PKR 0');
    }

    public function test_booking_enforces_clinic_hours_duration_overlap_conflict_and_patient_dedup(): void
    {
        $cat = ServiceCategory::create(['title' => 'Dental', 'slug' => 'dental', 'is_active' => true]);
        $srv = Service::create([
            'category_id' => $cat->id,
            'title' => 'Dental Implant',
            'slug' => 'dental-implant',
            'short_description' => '60 min procedure',
            'duration_minutes' => 60,
            'price_type' => 'starting_from',
            'starting_price' => 45000,
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $doc = Specialist::create([
            'name' => 'Dr. Test Surgeon',
            'slug' => 'dr-test-surgeon',
            'title' => 'Oral Surgeon',
            'qualification_summary' => 'BDS, FCPS',
            'is_active' => true,
        ]);

        // Find next Friday (closed) and next Sunday (open 10:00–22:00)
        $nextFriday = Carbon::now()->next(Carbon::FRIDAY)->toDateString();
        $nextSunday = Carbon::now()->next(Carbon::SUNDAY)->toDateString();

        // Friday must be closed!
        $this->getJson("/api/booking/available-slots?date={$nextFriday}&service_id={$srv->id}")
            ->assertStatus(200)
            ->assertJson(['available' => false]);

        // Sunday must be open including 20:30 (8:30 PM)!
        $sundayRes = $this->getJson("/api/booking/available-slots?date={$nextSunday}&service_id={$srv->id}")
            ->assertStatus(200)
            ->assertJson(['available' => true]);
        $slots = collect($sundayRes->json('slots'));
        $this->assertTrue($slots->contains(fn ($s) => $s['value'] === '20:30' && $s['is_available']));

        // First booking at 11:00 (60-minute duration blocks 11:00 AND 11:30)
        $this->postJson('/api/booking/store', [
            'service_id' => $srv->id,
            'specialist_id' => $doc->id,
            'appointment_date' => $nextSunday,
            'appointment_time_slot' => '11:00',
            'patient_name' => 'Ali Raza',
            'patient_phone' => '03001112233',
            'patient_email' => 'ali@example.com',
            'consent_accepted' => true,
        ])->assertStatus(201);

        // Double-booking 11:00 must return 409 Conflict
        $this->postJson('/api/booking/store', [
            'service_id' => $srv->id,
            'specialist_id' => $doc->id,
            'appointment_date' => $nextSunday,
            'appointment_time_slot' => '11:00',
            'patient_name' => 'Other Patient',
            'patient_phone' => '03009998877',
            'patient_email' => 'other@example.com',
            'consent_accepted' => true,
        ])->assertStatus(409);

        // Overlapping 11:30 must ALSO return 409 Conflict because 11:00 service is 60 mins!
        $this->postJson('/api/booking/store', [
            'service_id' => $srv->id,
            'specialist_id' => $doc->id,
            'appointment_date' => $nextSunday,
            'appointment_time_slot' => '11:30',
            'patient_name' => 'Overlap Patient',
            'patient_phone' => '03007776655',
            'patient_email' => 'overlap@example.com',
            'consent_accepted' => true,
        ])->assertStatus(409);

        // Second booking by SAME patient with +92 formatting at 14:00 must reuse SAME canonical Patient row
        $this->postJson('/api/booking/store', [
            'service_id' => $srv->id,
            'specialist_id' => $doc->id,
            'appointment_date' => $nextSunday,
            'appointment_time_slot' => '14:00',
            'patient_name' => 'Ali Raza',
            'patient_phone' => '+92 300 1112233',
            'patient_email' => 'ali@example.com',
            'consent_accepted' => true,
        ])->assertStatus(201);

        $this->assertSame(1, Patient::where('phone_e164', '+923001112233')->count());
    }

    public function test_international_quotation_dual_control_and_patient_acceptance_workflow(): void
    {
        $coord = $this->createUserWithRole('International Patient Coordinator', 'intl@maxcareclinics.pk');
        $doctor = $this->createUserWithRole('Doctor/Clinician', 'dr@maxcareclinics.pk');

        $this->post('/international/enquire', [
            'full_name' => 'Tariq Mahmood',
            'email' => 'tariq.uk@example.com',
            'phone' => '+44 7700 900123',
            'origin_country_code' => 'GB',
            'preferred_currency' => 'GBP',
            'consultation_preference' => 'video_consultation',
            'clinical_summary' => 'Seeking 2 dental implants during April visit.',
            'needs_airport_pickup' => 1,
            'consent_accepted' => 1,
        ])->assertRedirect();

        $case = InternationalCase::firstOrFail();
        $quoteService = app(QuotationService::class);
        $draft = $quoteService->createDraft($case, [
            'currency_code' => 'GBP',
            'valid_until' => now()->addDays(20)->toDateString(),
        ], [
            ['description' => 'Titanium Implants (x2)', 'quantity' => 2, 'unit_price' => 450],
        ], $coord);

        $quotation = $draft['quotation'];

        // Approval MUST fail before clinician verifies
        $this->expectException(\InvalidArgumentException::class);
        try {
            $quoteService->approveAndIssue($quotation, $coord);
        } catch (\InvalidArgumentException $e) {
            // Now clinician verifies, then coordinator approves & issues
            $quoteService->verifyClinically($quotation, $doctor);
            $issued = $quoteService->approveAndIssue($quotation->fresh(), $coord);

            $this->get('/international/quote/' . $issued['raw_token'])->assertStatus(200)->assertSee($quotation->quote_no);
            $this->post('/international/quote/' . $issued['raw_token'] . '/respond', [
                'decision' => 'accepted',
                'notes' => 'Booking flights for April 10.',
            ])->assertRedirect();

            $this->assertSame('accepted', $quotation->fresh()->status);
            $this->assertSame('consultation_requested', $case->fresh()->status);
            throw $e;
        }
    }

    public function test_camp_qr_registration_scoped_checkin_duplicate_prevention_and_clinic_referral(): void
    {
        $camp = Camp::firstOrFail();
        $unassignedStaff = $this->createUserWithRole('Camp Registration Staff', 'unassigned@maxcareclinics.pk');
        $assignedStaff = $this->createUserWithRole('Camp Registration Staff', 'assigned@maxcareclinics.pk');
        $campMgr = $this->createUserWithRole('Camp Manager', 'campmgr@maxcareclinics.pk');

        CampStaffAssignment::create([
            'camp_id' => $camp->id,
            'user_id' => $assignedStaff->id,
            'assignment_role' => 'registration_staff',
        ]);

        // Self-register visitor
        $regRes = $this->post(route('camps.register.store', $camp->slug), [
            'full_name' => 'Bilal Ahmed',
            'phone' => '03215554433',
            'consent_accepted' => 1,
        ]);
        $regRes->assertRedirect();

        $registration = CampRegistration::firstOrFail();
        $qrIssued = app(QrTokenService::class)->issue('camp_registration', $registration->id, now()->addDays(2));

        // Unassigned staff blocked (403)
        $this->actingAs($unassignedStaff)->postJson('/scanner/verify', [
            'qr_payload' => $qrIssued['payload'],
        ])->assertStatus(403)->assertJson(['scan_result' => 'unauthorized_camp']);

        // Assigned staff succeeds (Queue #1)
        $this->actingAs($assignedStaff)->postJson('/scanner/verify', [
            'qr_payload' => $qrIssued['payload'],
        ])->assertStatus(200)->assertJson(['scan_result' => 'success']);

        // Duplicate scan detected cleanly
        $this->actingAs($assignedStaff)->postJson('/scanner/verify', [
            'qr_payload' => $qrIssued['payload'],
        ])->assertStatus(200)->assertJson(['scan_result' => 'duplicate']);

        // 1-Click Referral reuses same canonical patient_id
        $this->actingAs($campMgr)->post(route('admin.camps.refer', $registration))->assertRedirect();
        $registration->refresh();
        $this->assertNotNull($registration->referral_enquiry_id);
        $this->assertSame($registration->patient_id, $registration->referralEnquiry->patient_id);
    }

    public function test_public_legal_seo_ai_agent_and_api_endpoints_return_200(): void
    {
        foreach ([
            '/',
            '/services',
            '/doctors',
            '/international',
            '/international/enquire',
            '/camps',
            '/contact',
            '/transformations',
            '/privacy-policy',
            '/terms-of-service',
            '/medical-disclaimer',
            '/sitemap.xml',
            '/llms.txt',
            '/llms-full.txt',
            '/api/v1/public/clinic-profile',
            '/api/v1/public/services',
            '/api/v1/public/doctors',
            '/api/v1/public/camps',
        ] as $url) {
            $this->get($url)->assertStatus(200);
        }

        $this->get('/llms.txt')->assertSee('Maxcare Clinics')->assertSee('Saturday – Thursday');
        $this->get('/sitemap.xml')->assertSee('<urlset', false);
    }
}
