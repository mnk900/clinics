<?php

namespace Tests\Feature;

use App\Domain\CheckIn\QrTokenService;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\CampStaffAssignment;
use App\Models\QrToken;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MedicalCampManagementTest extends TestCase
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
            'password' => Hash::make('StrongPass!2026#'),
            'is_active' => true,
        ]);
        $u->assignRole($role);
        return $u;
    }

    public function test_camp_creation_qr_generation_poster_pdf_and_no_pii_or_id_in_url(): void
    {
        $admin = $this->makeStaff('Super Administrator', 'campadmin@maxcare.test');
        $cat = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care', 'is_active' => true]);
        $doc = Specialist::create([
            'name' => 'Dr. Camp Dentist',
            'slug' => 'dr-camp-dentist',
            'title' => 'Dental Surgeon',
            'qualification_summary' => 'BDS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $this->actingAs($admin)->post('/admin/camps', [
            'title' => 'Islamabad Family Dental Camp',
            'camp_type' => 'dental',
            'city' => 'Islamabad',
            'venue_name' => 'F-7 Community Hall',
            'venue_address' => 'Street 12, Sector F-7/2',
            'google_maps_url' => 'https://maps.google.com/?q=33.72,73.05',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '16:00',
            'max_capacity' => 50,
            'participating_specialty_ids' => [$cat->id],
            'participating_doctor_ids' => [$doc->id],
            'campaign_tracking_code' => 'ISB-DEC-26',
            'visitor_instructions' => 'Bring previous X-rays if available.',
            'contact_details' => '+92 300 0559132',
            'slots_enabled' => 1,
            'retention_days' => 1825,
            'status' => 'published',
        ])->assertRedirect();

        $camp = Camp::where('title', 'Islamabad Family Dental Camp')->firstOrFail();
        $regUrl = $camp->publicRegistrationUrl();
        $this->assertStringContainsString('/camps/islamabad-family-dental-camp/register', $regUrl);
        $this->assertStringContainsString('campaign=ISB-DEC-26', $regUrl);
        $this->assertStringNotContainsString((string) $camp->id . '/register', $regUrl);

        // Printable Poster PDF returns valid %PDF-1.4
        $pdfRes = $this->actingAs($admin)->get('/admin/camps/' . $camp->id . '/poster.pdf');
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfRes->getContent());
    }

    public function test_public_registration_duplicate_prevention_minor_guardian_consent_and_capacity_limit(): void
    {
        $camp = Camp::create([
            'code' => 'CMP-CAP-01',
            'slug' => 'capacity-test-camp',
            'title' => 'Capacity Limited Camp',
            'camp_type' => 'dental',
            'venue_name' => 'Clinic Lawn',
            'venue_address' => 'Satellite Town',
            'city' => 'Rawalpindi',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'max_capacity' => 2,
            'public_qr_token' => 'tok-cap-01',
            'status' => 'published',
        ]);

        // 1. Minor without guardian consent MUST be rejected
        $this->post('/camps/' . $camp->slug . '/register', [
            'full_name' => 'Young Visitor',
            'phone' => '+923001110001',
            'visitor_age' => 14,
            'consent_accepted' => 1,
        ])->assertSessionHasErrors('guardian_name');

        // 2. Minor WITH guardian consent succeeds (1 of 2)
        $this->post('/camps/' . $camp->slug . '/register', [
            'full_name' => 'Young Visitor',
            'phone' => '+923001110001',
            'visitor_age' => 14,
            'is_minor' => 1,
            'guardian_name' => 'Father Name',
            'guardian_relation' => 'Father',
            'guardian_phone' => '+923001110099',
            'guardian_consent_accepted' => 1,
            'consent_accepted' => 1,
            'via_qr' => 1,
        ])->assertRedirect();

        // 3. Duplicate registration for same visitor retrieves existing pass without incrementing count
        $this->post('/camps/' . $camp->slug . '/register', [
            'full_name' => 'Young Visitor',
            'phone' => '+923001110001',
            'visitor_age' => 14,
            'is_minor' => 1,
            'guardian_name' => 'Father Name',
            'guardian_phone' => '+923001110099',
            'guardian_consent_accepted' => 1,
            'consent_accepted' => 1,
        ])->assertRedirect();
        $this->assertSame(1, CampRegistration::where('camp_id', $camp->id)->count());

        // 4. Second distinct visitor succeeds (2 of 2 — capacity now full!)
        $this->post('/camps/' . $camp->slug . '/register', [
            'full_name' => 'Adult Visitor',
            'phone' => '+923002220002',
            'visitor_age' => 32,
            'consent_accepted' => 1,
        ])->assertRedirect();

        // 5. Third visitor MUST be rejected because max_capacity (2) is reached!
        $this->post('/camps/' . $camp->slug . '/register', [
            'full_name' => 'Overflow Visitor',
            'phone' => '+923003330003',
            'visitor_age' => 29,
            'consent_accepted' => 1,
        ])->assertSessionHasErrors('camp');

        $this->assertSame(2, CampRegistration::where('camp_id', $camp->id)->count());
    }

    public function test_scanner_edge_cases_invalid_expired_wrong_camp_cancelled_duplicate_manual_and_offline_sync(): void
    {
        $manager = $this->makeStaff('Camp Manager', 'campmgr@maxcare.test');
        $staff = $this->makeStaff('Camp Registration Staff', 'campstaff@maxcare.test');

        $campA = Camp::create([
            'code' => 'CMP-A', 'slug' => 'camp-a', 'title' => 'Camp Alpha', 'camp_type' => 'dental',
            'venue_name' => 'Hall A', 'venue_address' => 'Addr A', 'city' => 'Rawalpindi',
            'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00', 'end_time' => '16:00:00',
            'public_qr_token' => 'tok-a', 'status' => 'active',
        ]);
        $campB = Camp::create([
            'code' => 'CMP-B', 'slug' => 'camp-b', 'title' => 'Camp Beta', 'camp_type' => 'medical',
            'venue_name' => 'Hall B', 'venue_address' => 'Addr B', 'city' => 'Lahore',
            'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00', 'end_time' => '16:00:00',
            'public_qr_token' => 'tok-b', 'status' => 'active',
        ]);

        CampStaffAssignment::create(['camp_id' => $campA->id, 'user_id' => $staff->id, 'assignment_role' => 'registration_staff']);
        CampStaffAssignment::create(['camp_id' => $campB->id, 'user_id' => $staff->id, 'assignment_role' => 'registration_staff']);

        // Register 3 visitors into Camp A
        $this->post('/camps/camp-a/register', ['full_name' => 'Visitor Valid', 'phone' => '+923011111111', 'consent_accepted' => 1, 'via_qr' => 1]);
        $this->post('/camps/camp-a/register', ['full_name' => 'Visitor Cancelled', 'phone' => '+923022222222', 'consent_accepted' => 1]);
        $this->post('/camps/camp-a/register', ['full_name' => 'Visitor Offline', 'phone' => '+923033333333', 'consent_accepted' => 1]);

        $regs = CampRegistration::where('camp_id', $campA->id)->orderBy('id')->get();
        $qrService = app(QrTokenService::class);
        $validQr = $qrService->issue('camp_registration', $regs[0]->id, now()->addHours(8))['payload'];
        $expiredQr = $qrService->issue('camp_registration', $regs[0]->id, now()->subMinutes(5))['payload'];
        $cancelledQr = $qrService->issue('camp_registration', $regs[1]->id, now()->addHours(8))['payload'];
        $offlineQr = $qrService->issue('camp_registration', $regs[2]->id, now()->addHours(8))['payload'];

        // Cancel registration #2
        $regs[1]->update(['status' => 'cancelled']);

        // Invalid QR -> 400
        $this->actingAs($staff)->postJson('/scanner/inspect', ['qr_payload' => 'v1.fake.bad'])->assertStatus(400)->assertJsonPath('scan_result', 'invalid');

        // Expired QR -> 410
        $this->actingAs($staff)->postJson('/scanner/inspect', ['qr_payload' => $expiredQr])->assertStatus(410)->assertJsonPath('scan_result', 'expired');

        // Wrong camp (pass for Camp A scanned while active camp is Camp B) -> 422
        $this->actingAs($staff)->postJson('/scanner/inspect', ['qr_payload' => $validQr, 'expected_camp_id' => $campB->id])
            ->assertStatus(422)->assertJsonPath('scan_result', 'wrong_camp');

        // Cancelled registration -> 409
        $this->actingAs($staff)->postJson('/scanner/inspect', ['qr_payload' => $cancelledQr, 'expected_camp_id' => $campA->id])
            ->assertStatus(409)->assertJsonPath('scan_result', 'cancelled');

        // Step 1 Inspect valid pass -> 200 ready (NOT checked in yet!)
        $this->actingAs($staff)->postJson('/scanner/inspect', ['qr_payload' => $validQr, 'expected_camp_id' => $campA->id])
            ->assertStatus(200)->assertJsonPath('scan_result', 'ready');
        $this->assertNull($regs[0]->fresh()->checked_in_at);

        // Step 2 Confirm Check-In -> 200 success
        $this->actingAs($staff)->postJson('/scanner/verify', ['qr_payload' => $validQr, 'expected_camp_id' => $campA->id])
            ->assertStatus(200)->assertJsonPath('scan_result', 'success');
        $this->assertNotNull($regs[0]->fresh()->checked_in_at);

        // Duplicate scan -> 200 duplicate (no queue increment!)
        $this->actingAs($staff)->postJson('/scanner/verify', ['qr_payload' => $validQr, 'expected_camp_id' => $campA->id])
            ->assertStatus(200)->assertJsonPath('scan_result', 'duplicate');

        // Manual Search fallback by registration number & mobile
        $this->actingAs($staff)->getJson('/scanner/search?q=' . $regs[2]->registration_no)
            ->assertStatus(200)
            ->assertJsonFragment(['registration_no' => $regs[2]->registration_no]);

        // Offline Sync idempotency: submitting same idempotency_key twice checks in ONCE cleanly
        $idemPayload = [
            'items' => [
                ['idempotency_key' => 'off-sync-1001', 'qr_payload' => $offlineQr, 'expected_camp_id' => $campA->id],
            ],
        ];
        $this->actingAs($staff)->postJson('/scanner/sync-offline', $idemPayload)
            ->assertStatus(200)
            ->assertJsonPath('results.0.scan_result', 'success');

        $this->actingAs($staff)->postJson('/scanner/sync-offline', $idemPayload)
            ->assertStatus(200)
            ->assertJsonPath('results.0.scan_result', 'already_synced');

        // Walk-In registration + Analytics + CSV & Excel Exports
        $this->actingAs($staff)->post('/scanner/walk-in', [
            'camp_id' => $campA->id,
            'full_name' => 'WalkIn Guest',
            'phone' => '+923044444444',
        ])->assertRedirect();
        $this->assertDatabaseHas('camp_registrations', ['registration_source' => 'walk_in_staff', 'status' => 'checked_in']);

        $this->actingAs($manager)->get('/admin/camps/visitors?camp_id=' . $campA->id . '&registration_source=walk_in_staff')
            ->assertStatus(200)->assertSee('WalkIn Guest');

        $this->actingAs($manager)->get('/admin/camps/analytics?camp_id=' . $campA->id)
            ->assertStatus(200)->assertSee('Camp-Wise');

        $csvRes = $this->actingAs($manager)->get('/admin/camps/export?format=csv&camp_id=' . $campA->id);
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));

        $xlsRes = $this->actingAs($manager)->get('/admin/camps/export?format=excel&camp_id=' . $campA->id);
        $xlsRes->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $xlsRes->headers->get('Content-Type'));
        $this->assertStringContainsString('<Workbook', (string) $xlsRes->getContent());
    }
}
