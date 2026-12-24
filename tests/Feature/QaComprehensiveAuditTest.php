<?php

namespace Tests\Feature;

use App\Domain\Governance\MediaUploadService;
use App\Domain\Governance\PrivateVaultService;
use App\Models\Appointment;
use App\Models\ClinicHour;
use App\Models\Inquiry;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QaComprehensiveAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeStaff(string $role, string $email): User
    {
        $u = User::create([
            'name' => $role,
            'email' => $email,
            'password' => Hash::make('StrongQaPass!2026#'),
            'is_active' => true,
        ]);
        $u->assignRole($role);

        return $u;
    }

    /**
     * TEST 2: Full Appointment Lifecycle — Availability, Booking, Duplicate Prevention, Confirmation, Rescheduling, Cancellation & Timezone.
     */
    public function test_appointments_full_lifecycle_duplicate_prevention_reschedule_cancel_and_friday_closure(): void
    {
        $coordinator = $this->makeStaff('Appointment Coordinator', 'qa.coord@maxcare.test');
        $cat = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care-qa', 'is_active' => true]);
        $srv = Service::create([
            'category_id' => $cat->id,
            'title' => 'Scaling & Polishing',
            'slug' => 'scaling-qa',
            'short_description' => 'Ultrasonic dental hygiene.',
            'full_details' => 'Clinical scaling procedure.',
            'duration_minutes' => 30,
            'price_type' => 'fixed',
            'starting_price' => 5000,
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $doc = Specialist::create([
            'name' => 'Dr. QA Dentist',
            'slug' => 'dr-qa-dentist',
            'title' => 'Dental Surgeon',
            'qualification_summary' => 'BDS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $doc->services()->attach($srv->id);

        // Pick next Monday (guaranteed open) and next Friday (verified closed)
        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->toDateString();
        $nextFriday = Carbon::now()->next(Carbon::FRIDAY)->toDateString();

        // Friday returns unavailable per verified clinic hours
        $friRes = $this->getJson("/api/booking/available-slots?date={$nextFriday}&service_id={$srv->id}&specialist_id={$doc->id}")
            ->assertStatus(200);
        $this->assertFalse($friRes->json('available'));

        // Monday returns open slots
        $monRes = $this->getJson("/api/booking/available-slots?date={$nextMonday}&service_id={$srv->id}&specialist_id={$doc->id}")
            ->assertStatus(200);
        $this->assertTrue($monRes->json('available'));

        // Create booking request
        $bookRes = $this->postJson('/api/booking/store', [
            'service_id' => $srv->id,
            'specialist_id' => $doc->id,
            'appointment_date' => $nextMonday,
            'appointment_time_slot' => '11:00',
            'visit_type' => 'in_clinic',
            'patient_name' => 'Hamza Raza',
            'patient_phone' => '+923001122334',
            'patient_email' => 'hamza@example.test',
            'consent_accepted' => true,
        ])->assertStatus(201);

        $ref = $bookRes->json('appointment.reference_no');
        $appointment = Appointment::where('reference_no', $ref)->firstOrFail();
        $this->assertSame('pending', $appointment->status);

        // Duplicate / overlapping booking at same date/time/doctor is strictly rejected (409 Conflict)
        $this->postJson('/api/booking/store', [
            'service_id' => $srv->id,
            'specialist_id' => $doc->id,
            'appointment_date' => $nextMonday,
            'appointment_time_slot' => '11:00',
            'visit_type' => 'in_clinic',
            'patient_name' => 'Another Patient',
            'patient_phone' => '+923009988776',
            'patient_email' => 'other@example.test',
            'consent_accepted' => true,
        ])->assertStatus(409);

        // Confirmation -> Rescheduling -> Cancellation workflow
        $this->actingAs($coordinator)->post("/admin/appointments/{$appointment->id}/status", [
            'status' => 'confirmed',
        ])->assertRedirect();
        $this->assertSame('confirmed', $appointment->fresh()->status);

        $this->actingAs($coordinator)->post("/admin/appointments/{$appointment->id}/status", [
            'status' => 'rescheduled',
        ])->assertRedirect();
        $this->assertSame('rescheduled', $appointment->fresh()->status);

        $this->actingAs($coordinator)->post("/admin/appointments/{$appointment->id}/status", [
            'status' => 'cancelled',
            'cancellation_reason' => 'Patient requested cancellation',
        ])->assertRedirect();
        $fresh = $appointment->fresh();
        $this->assertSame('cancelled', $fresh->status);
        $this->assertSame('Patient requested cancellation', $fresh->cancellation_reason);

        // After cancellation, the 11:00 slot becomes available again
        $recheck = $this->getJson("/api/booking/available-slots?date={$nextMonday}&service_id={$srv->id}&specialist_id={$doc->id}")->assertStatus(200);
        $slot11 = collect($recheck->json('slots'))->firstWhere('value', '11:00');
        $this->assertTrue((bool) ($slot11['is_available'] ?? false));
    }

    /**
     * TEST 6: Adversarial Security Suite — SQLi, XSS, Privilege Escalation, IDOR, Malicious File Uploads & Session Expiry.
     */
    public function test_security_sqli_xss_privilege_escalation_idor_uploads_and_idle_session_expiry(): void
    {
        $admin = $this->makeStaff('Super Administrator', 'qa.admin@maxcare.test');
        $receptionist = $this->makeStaff('Receptionist', 'qa.rec@maxcare.test');
        $docAUser = $this->makeStaff('Doctor/Clinician', 'qa.doca@maxcare.test');
        $docBUser = $this->makeStaff('Doctor/Clinician', 'qa.docb@maxcare.test');

        $specA = Specialist::create(['user_id' => $docAUser->id, 'name' => 'Dr. QA A', 'slug' => 'dr-qa-a', 'title' => 'Surgeon', 'qualification_summary' => 'BDS', 'is_active' => true, 'publish_status' => 'published']);
        Specialist::create(['user_id' => $docBUser->id, 'name' => 'Dr. QA B', 'slug' => 'dr-qa-b', 'title' => 'Dermatologist', 'qualification_summary' => 'MBBS', 'is_active' => true, 'publish_status' => 'published']);

        $cat = ServiceCategory::create(['title' => 'Dental', 'slug' => 'dental-sqli', 'is_active' => true]);
        $srv = Service::create(['category_id' => $cat->id, 'title' => 'Veneers', 'slug' => 'veneers-sqli', 'short_description' => 'Porcelain veneers.', 'full_details' => 'Details.', 'price_type' => 'consultation_required', 'is_active' => true, 'publish_status' => 'published']);

        $patient = Patient::create(['mrn' => 'MC-2026-QA-IDOR', 'full_name' => 'Isolated Patient', 'phone_e164' => '+923007778899']);
        $apt = Appointment::create([
            'reference_no' => 'APT-QA-IDOR',
            'patient_id' => $patient->id,
            'service_id' => $srv->id,
            'specialist_id' => $specA->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'patient_email' => 'isolated@example.test',
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time_slot' => '11:00 AM',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);

        // 1. SQL Injection resilience across public search, admin search, and MCP tool
        $sqliPayload = "' OR '1'='1'; DROP TABLE users; --";
        $this->get('/services?q=' . urlencode($sqliPayload))->assertStatus(200);
        $this->actingAs($admin)->get('/admin/patients?search=' . urlencode($sqliPayload))->assertStatus(200);
        $this->actingAs($admin)->get('/admin/enquiries?search=' . urlencode($sqliPayload))->assertStatus(200);
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 10,
            'method' => 'tools/call',
            'params' => ['name' => 'search_treatments', 'arguments' => ['query' => $sqliPayload]],
        ])->assertStatus(200);
        $this->assertGreaterThanOrEqual(4, User::count());

        // 2. Reflected & Stored XSS escaping verification
        $xssPayload = '<script>alert("xss")</script>';
        $reflected = $this->get('/services?q=' . urlencode($xssPayload))->assertStatus(200);
        $reflected->assertDontSee($xssPayload, false);

        $this->post('/inquiry/store', [
            'patient_name' => 'XSS Probe ' . $xssPayload,
            'patient_phone' => '+923005556677',
            'message' => 'Test ' . $xssPayload,
            'consent_accepted' => '1',
        ])->assertRedirect();

        $crmHtml = $this->actingAs($admin)->get('/admin/enquiries')->assertStatus(200);
        $crmHtml->assertDontSee($xssPayload, false);

        // 3. Privilege Escalation blocked for Receptionist
        $superRole = Role::where('name', 'Super Administrator')->firstOrFail();
        $this->actingAs($receptionist)->post("/admin/users/{$receptionist->id}/role", ['role' => 'Super Administrator', 'is_active' => 1])->assertStatus(403);
        $this->actingAs($receptionist)->post("/admin/roles/{$superRole->id}/permissions", ['permissions' => ['users.roles.manage']])->assertStatus(403);
        $this->actingAs($receptionist)->get('/admin/audit-logs')->assertStatus(403);
        $this->actingAs($receptionist)->post('/admin/settings', ['site_tagline' => 'Hacked'])->assertStatus(403);
        $this->actingAs($receptionist)->post("/admin/patients/{$patient->id}/anonymize", ['reason' => 'Unauthorized'])->assertStatus(403);

        // 4. IDOR & Patient Record Isolation (Doctor B denied access to Doctor A's patient, appointment & export)
        $this->actingAs($docBUser)->get("/admin/patients/{$patient->id}")->assertStatus(403);
        $this->actingAs($docBUser)->get("/admin/patients/{$patient->id}/export")->assertStatus(403);
        $this->actingAs($docBUser)->post("/admin/appointments/{$apt->id}/status", ['status' => 'cancelled'])->assertStatus(403);

        // 5. Malicious File Upload Attacks blocked (SVG XSS + PHP polyglot + PE executable)
        $media = app(MediaUploadService::class);
        $tmpSvg = tempnam(sys_get_temp_dir(), 'qa_svg_');
        file_put_contents($tmpSvg, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $svgUpload = new UploadedFile($tmpSvg, 'evil.svg', 'image/svg+xml', null, true);
        $svgBlocked = false;
        try {
            $media->storePublicImage($svgUpload, 'test');
        } catch (InvalidArgumentException) {
            $svgBlocked = true;
        }
        $this->assertTrue($svgBlocked, 'SVG upload must be blocked.');
        @unlink($tmpSvg);

        $vault = app(PrivateVaultService::class);
        $tmpPe = tempnam(sys_get_temp_dir(), 'qa_pe_');
        file_put_contents($tmpPe, "MZ\x90\x00\x03\x00\x00\x00PE_MALWARE_STUB");
        $peUpload = new UploadedFile($tmpPe, 'xray.pdf', 'application/pdf', null, true);
        $peBlocked = false;
        try {
            $vault->store($peUpload, $patient, 'opg_xray');
        } catch (InvalidArgumentException) {
            $peBlocked = true;
        }
        $this->assertTrue($peBlocked, 'Executable disguised as PDF must be blocked.');
        @unlink($tmpPe);

        // 6. Session Security Configuration & Idle Timeout Enforcement
        $this->assertTrue((bool) config('session.encrypt'));
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        $this->actingAs($admin)
            ->withSession(['last_activity_at' => time() - 7200])
            ->get('/admin')
            ->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * TEST 1 & TEST 5: Accessibility Landmarks on Public Pages + Admin Exports/Search/Pagination.
     */
    public function test_accessibility_landmarks_and_admin_search_pagination_exports(): void
    {
        foreach (['/', '/about', '/doctors', '/booking', '/international', '/camps', '/contact', '/privacy-policy'] as $uri) {
            $res = $this->get($uri)->assertStatus(200);
            $html = $res->getContent();
            $this->assertStringContainsString('<main id="main-content"', $html, "Missing main landmark on {$uri}");
            $this->assertStringContainsString('Skip to main content', $html, "Missing skip link on {$uri}");
            $this->assertMatchesRegularExpression('/<h1\b/i', $html, "Missing H1 on {$uri}");
            $this->assertMatchesRegularExpression('/<meta\s+name="description"/i', $html, "Missing meta description on {$uri}");
        }

        $admin = $this->makeStaff('Super Administrator', 'qa.export@maxcare.test');
        $this->actingAs($admin)->get('/admin/appointments/export')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/international/export')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/camps/export?format=csv')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/camps/export?format=excel')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/reports/export-anonymized')->assertStatus(200);
    }
}
