<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\InternationalCase;
use App\Models\InternationalTravelResource;
use App\Models\PatientDocument;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaxcareInternationalModuleTest extends TestCase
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

    public function test_all_8_integrated_international_pages_return_200(): void
    {
        $pages = [
            '/international',
            '/international/treatments',
            '/international/how-it-works',
            '/international/enquire',
            '/international/consultation',
            '/international/travel-accommodation',
            '/international/faqs',
            '/international/contact',
        ];

        foreach ($pages as $url) {
            $this->get($url)->assertStatus(200);
        }

        // Verify i18n language files exist for English, Arabic, and Urdu
        $this->assertFileExists(lang_path('en/international.php'));
        $this->assertFileExists(lang_path('ar/international.php'));
        $this->assertFileExists(lang_path('ur/international.php'));
    }

    public function test_international_enquiry_encrypted_vault_separate_consent_and_mandatory_disclaimer(): void
    {
        Storage::fake('local');

        $cat = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care', 'is_active' => true]);
        $srv = Service::create([
            'category_id' => $cat->id,
            'title' => 'Full Arch Implants',
            'slug' => 'full-arch-implants',
            'short_description' => 'Restorative implants',
            'duration_minutes' => 60,
            'price_type' => 'consultation_required',
            'is_international_eligible' => true,
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        // Valid PNG bytes for clinical photo
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $tmpFile = tempnam(sys_get_temp_dir(), 'xray') . '.png';
        file_put_contents($tmpFile, $pngBytes);
        $upload = new UploadedFile($tmpFile, 'opg_xray.png', 'image/png', null, true);

        $response = $this->post('/international/enquire', [
            'full_name' => 'Zainab Overseas',
            'patient_age' => 36,
            'origin_country_code' => 'GB',
            'email' => 'zainab@ukpatient.test',
            'phone' => '+447700900555',
            'preferred_currency' => 'GBP',
            'service_category_id' => $cat->id,
            'primary_service_id' => $srv->id,
            'clinical_summary' => 'Missing upper molars, seeking implant options.',
            'preferred_arrival_date' => now()->addDays(30)->toDateString(),
            'flexible_travel_dates' => 1,
            'consultation_preference' => 'video_consultation',
            'additional_info' => 'Available evenings UK time.',
            'visitor_timezone' => 'Europe/London',
            'document_category' => 'opg_xray',
            'attachments' => [$upload],
            'consent_accepted' => 1,
            'marketing_consent' => 0,
            'whatsapp_ack_opt_in' => 1,
        ]);

        $response->assertRedirect();
        $redirectUrl = $response->headers->get('Location');
        $this->assertStringContainsString('/international/confirmation/INT-', (string) $redirectUrl);

        // Follow signed confirmation page and verify mandatory disclaimer verbatim
        $this->get($redirectUrl)
            ->assertStatus(200)
            ->assertSee('Your enquiry has been received. This is not a confirmed appointment, diagnosis or guaranteed treatment quotation.');

        $case = InternationalCase::where('origin_country_code', 'GB')->firstOrFail();
        $this->assertSame('records_received', $case->status);
        $this->assertFalse($case->marketing_consent);
        $this->assertTrue($case->flexible_travel_dates);
        $this->assertSame('video_consultation', $case->consultation_preference);

        // Verify document is stored privately & AES-256 encrypted (NOT raw PNG bytes in storage!)
        $doc = PatientDocument::where('attachable_id', $case->id)->firstOrFail();
        $this->assertTrue($doc->is_encrypted);
        $this->assertSame('local', $doc->disk);
        $this->assertStringStartsWith('vault/patients/', $doc->storage_path);
        $this->assertNotNull($doc->retention_until);
        Storage::disk('local')->assertExists($doc->storage_path);
        $this->assertNotSame($pngBytes, Storage::disk('local')->get($doc->storage_path));
    }

    public function test_private_vault_blocks_malware_disguised_as_image(): void
    {
        Storage::fake('local');
        $patient = \App\Models\Patient::create([
            'mrn' => 'MC-2026-MAL01',
            'full_name' => 'Security Test',
            'phone_e164' => '+923001119999',
            'country_code' => 'GB',
            'patient_type' => 'international',
        ]);

        $badFile = tempnam(sys_get_temp_dir(), 'bad') . '.png';
        file_put_contents($badFile, '<?php echo "malicious"; ?>');
        $upload = new UploadedFile($badFile, 'fake.png', 'image/png', null, true);

        $vault = app(\App\Domain\Governance\PrivateVaultService::class);
        $this->expectException(\InvalidArgumentException::class);
        $vault->store($upload, $patient, 'opg_xray');
    }

    public function test_admin_international_workbench_10_statuses_clinician_review_pdf_export_and_travel_governance(): void
    {
        $superAdmin = $this->makeStaff('Super Administrator', 'intlsuper@maxcare.test');
        $doctor = $this->makeStaff('Doctor/Clinician', 'intldoc@maxcare.test');
        $cat = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care', 'is_active' => true]);
        $srv = Service::create([
            'category_id' => $cat->id,
            'title' => 'Zirconia Crowns',
            'slug' => 'zirconia-crowns',
            'short_description' => 'Crowns',
            'duration_minutes' => 60,
            'price_type' => 'starting_from',
            'starting_price' => 30000,
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $spec = Specialist::create([
            'name' => 'Dr. Intl Specialist',
            'slug' => 'dr-intl-specialist',
            'title' => 'Prosthodontist',
            'qualification_summary' => 'BDS, FCPS',
            'accepts_international' => true,
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        // Book an international video consultation from public page
        $this->post('/international/consultation', [
            'full_name' => 'Omar UAE',
            'email' => 'omar@uae.test',
            'phone' => '+971501234567',
            'origin_country_code' => 'AE',
            'appointment_type' => 'video_consultation',
            'specialist_id' => $spec->id,
            'service_id' => $srv->id,
            'appointment_date' => now()->addDays(4)->toDateString(),
            'appointment_time_slot' => '15:00',
            'duration_minutes' => 45,
            'visitor_timezone' => 'Asia/Dubai',
            'consent_accepted' => 1,
        ])->assertRedirect();

        $case = InternationalCase::where('origin_country_code', 'AE')->firstOrFail();
        $this->assertSame('consultation_requested', $case->status);
        $this->assertDatabaseHas('appointments', [
            'international_case_id' => $case->id,
            'appointment_type' => 'video_consultation',
            'duration_minutes' => 45,
        ]);

        // Admin views workbench, updates status through 10-status taxonomy, adds clinician review & internal note
        $this->actingAs($superAdmin)->get('/admin/international/' . $case->id)->assertStatus(200);
        $this->actingAs($superAdmin)->patch('/admin/international/' . $case->id, [
            'status' => 'clinical_review_pending',
            'status_note' => 'Assigned for specialist imaging review',
            'assigned_specialist_id' => $spec->id,
        ])->assertRedirect();

        $this->actingAs($doctor)->post('/admin/international/' . $case->id . '/clinician-review', [
            'clinician_review_notes' => 'Suitable for 6 zirconia crowns pending in-person OPG.',
            'next_status' => 'proposal_sent',
        ])->assertRedirect();

        $this->actingAs($superAdmin)->post('/admin/international/' . $case->id . '/notes', [
            'body' => 'Coordinator confirmed Dubai flight window.',
        ])->assertRedirect();

        // Draft quotation -> Clinical verification -> PDF generation
        $this->actingAs($superAdmin)->post('/admin/international/' . $case->id . '/quotations', [
            'currency_code' => 'AED',
            'valid_until' => now()->addDays(30)->toDateString(),
            'items' => [
                ['description' => 'Zirconia Crown Package (6 Units)', 'quantity' => 6, 'unit_price' => 450],
            ],
        ])->assertRedirect();

        $quote = Quotation::where('international_case_id', $case->id)->firstOrFail();
        $pdfRes = $this->actingAs($superAdmin)->get('/admin/quotations/' . $quote->id . '/pdf');
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfRes->getContent());

        // CSV export permission works
        $exportRes = $this->actingAs($superAdmin)->get('/admin/international/export');
        $exportRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $exportRes->headers->get('Content-Type'));

        // Travel & Stay Governance: new listing MUST NOT show as official partner until verified!
        $this->actingAs($superAdmin)->post('/admin/international/travel', [
            'resource_type' => 'hotel',
            'name' => 'Pearl Continental Rawalpindi',
            'distance_from_clinic' => '20 mins',
            'description' => '5-star hotel in Saddar.',
            'publish_status' => 'published',
        ])->assertRedirect();

        $travelRes = InternationalTravelResource::where('name', 'Pearl Continental Rawalpindi')->firstOrFail();
        $this->assertFalse($travelRes->isOfficialPartner());
        $this->get('/international/travel-accommodation')
            ->assertStatus(200)
            ->assertSee('Pearl Continental Rawalpindi')
            ->assertDontSee('Verified MAXCARE Partner');

        // After formal verification -> official partner badge appears
        $this->actingAs($superAdmin)->post('/admin/international/travel/' . $travelRes->id . '/verify-partner')->assertRedirect();
        $this->get('/international/travel-accommodation')
            ->assertStatus(200)
            ->assertSee('Verified MAXCARE Partner');
    }
}
