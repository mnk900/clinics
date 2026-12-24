<?php

namespace Tests\Feature;

use App\Models\BeforeAfterCase;
use App\Models\Camp;
use App\Models\Faq;
use App\Models\Patient;
use App\Models\PatientConsent;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicRedesignAndGovernanceTest extends TestCase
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

    public function test_all_17_required_public_pages_and_seo_endpoints_return_200(): void
    {
        $dental = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care', 'description' => 'Dental specialty', 'is_active' => true]);
        $aesthetics = ServiceCategory::create(['title' => 'Aesthetics & Dermatology', 'slug' => 'aesthetics-dermatology', 'description' => 'Skin specialty', 'is_active' => true]);
        $hair = ServiceCategory::create(['title' => 'Hair Restoration', 'slug' => 'hair-restoration', 'description' => 'Hair specialty', 'is_active' => true]);

        $srv = Service::create([
            'category_id' => $dental->id,
            'title' => 'Porcelain Veneers',
            'slug' => 'porcelain-veneers',
            'short_description' => 'Custom ceramic restorations.',
            'full_details' => 'Comprehensive restorative dentistry overview.',
            'conditions_addressed_json' => ['Tooth discoloration', 'Minor spacing'],
            'patient_suitability' => 'Adults with healthy periodontal support.',
            'assessment_requirements' => 'Digital OPG and clinical smile evaluation.',
            'procedure_stages_json' => ['Consultation & Scan', 'Tooth Preparation', 'Final Bonding'],
            'expected_visits' => '2 visits over 7 days',
            'risks_and_limitations' => 'Mild transient sensitivity may occur.',
            'recovery_timeline' => 'Immediate return to routine activity.',
            'aftercare_notes' => 'Avoid biting hard shells; routine hygiene checkups.',
            'duration_minutes' => 60,
            'price_type' => 'starting_from',
            'starting_price' => 35000,
            'image_alt_text' => 'Porcelain Veneers clinical preview',
            'meta_title' => 'Porcelain Veneers Rawalpindi | Maxcare Clinics',
            'meta_description' => 'Verified ceramic veneer care in Rawalpindi.',
            'canonical_url' => 'https://maxcareclinics.pk/services/dental-care/porcelain-veneers',
            'og_title' => 'Porcelain Veneers at Maxcare',
            'og_description' => 'Clinically supervised aesthetic dentistry.',
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        Faq::create([
            'scope' => 'service',
            'service_id' => $srv->id,
            'question' => 'How many visits are needed for veneers?',
            'answer' => 'Typically two clinical appointments after initial assessment.',
            'is_published' => true,
        ]);

        $doc = Specialist::create([
            'name' => 'Dr. Ayesha Tariq',
            'slug' => 'dr-ayesha-tariq',
            'title' => 'Consultant Restorative Dentist',
            'specialization' => 'Prosthodontics',
            'qualification_summary' => 'BDS, FCPS',
            'verified_credentials' => 'PMDC Verified Specialist Registration',
            'areas_of_practice_json' => ['Ceramic Veneers', 'Full-Mouth Rehabilitation'],
            'years_experience' => 9,
            'availability_summary' => 'Sat – Thu, 11:00 AM – 7:00 PM',
            'bio' => 'Dedicated to evidence-based restorative dentistry.',
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $srv->specialists()->attach($doc->id);

        Testimonial::create([
            'display_name' => 'S. K.',
            'patient_country' => 'Rawalpindi, Pakistan',
            'service_id' => $srv->id,
            'rating' => 5,
            'content' => 'Thorough clinical explanation and calm environment.',
            'source' => 'verified_visit',
            'publish_status' => 'published',
        ]);

        Camp::create([
            'code' => 'CAMP-2026-PUB',
            'title' => 'Rawalpindi Dental Screening Camp',
            'slug' => 'rawalpindi-dental-camp',
            'public_qr_token' => 'qr-camp-pub-2026',
            'camp_type' => 'dental',
            'status' => 'registration_open',
            'venue_name' => 'Maxcare HQ',
            'venue_address' => 'Satellite Town',
            'city' => 'Rawalpindi',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'is_public' => true,
        ]);

        $requiredPages = [
            '/',
            '/about',
            '/specialties',
            '/dental-care',
            '/aesthetics-dermatology',
            '/hair-restoration',
            '/services/dental-care/porcelain-veneers',
            '/doctors',
            '/specialists',
            '/doctors/dr-ayesha-tariq',
            '/transformations',
            '/testimonials',
            '/camps',
            '/contact',
            '/booking',
            '/privacy-policy',
            '/terms-and-conditions',
            '/medical-disclaimer',
        ];

        foreach ($requiredPages as $url) {
            $this->get($url)->assertStatus(200);
        }

        // Verify reusable treatment page renders all structured clinical sections & SEO tags
        $this->get('/services/dental-care/porcelain-veneers')
            ->assertSee('Porcelain Veneers Rawalpindi | Maxcare Clinics')
            ->assertSee('https://maxcareclinics.pk/services/dental-care/porcelain-veneers')
            ->assertSee('Tooth discoloration')
            ->assertSee('Adults with healthy periodontal support.')
            ->assertSee('Digital OPG and clinical smile evaluation.')
            ->assertSee('Final Bonding')
            ->assertSee('2 visits over 7 days')
            ->assertSee('Mild transient sensitivity may occur.')
            ->assertSee('Dr. Ayesha Tariq')
            ->assertSee('How many visits are needed for veneers?');

        // Verify SEO endpoints
        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('/about', false)
            ->assertSee('/dental-care', false)
            ->assertSee('/testimonials', false);

        $this->get('/robots.txt')
            ->assertStatus(200)
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap:');
    }

    public function test_all_four_pricing_modes_work_and_never_display_pkr_0(): void
    {
        $cat = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care', 'is_active' => true]);

        $fixed = Service::create(['category_id' => $cat->id, 'title' => 'Scaling', 'slug' => 'scaling', 'short_description' => 's', 'duration_minutes' => 30, 'price_type' => 'fixed', 'starting_price' => 8000, 'is_active' => true, 'publish_status' => 'published']);
        $starting = Service::create(['category_id' => $cat->id, 'title' => 'Implant', 'slug' => 'implant', 'short_description' => 's', 'duration_minutes' => 60, 'price_type' => 'starting_from', 'starting_price' => 85000, 'is_active' => true, 'publish_status' => 'published']);
        $consult = Service::create(['category_id' => $cat->id, 'title' => 'Ortho', 'slug' => 'ortho', 'short_description' => 's', 'duration_minutes' => 45, 'price_type' => 'consultation_required', 'starting_price' => 0, 'is_active' => true, 'publish_status' => 'published']);
        $hidden = Service::create(['category_id' => $cat->id, 'title' => 'Custom Surgery', 'slug' => 'custom-surgery', 'short_description' => 's', 'duration_minutes' => 60, 'price_type' => 'not_disclosed', 'starting_price' => 0, 'is_active' => true, 'publish_status' => 'published']);

        $this->assertSame('PKR 8,000', $fixed->formattedPrice());
        $this->assertSame('From PKR 85,000', $starting->formattedPrice());
        $this->assertSame('Price on Consultation', $consult->formattedPrice());
        $this->assertSame('Price Not Disclosed', $hidden->formattedPrice());

        $this->get('/dental-care')
            ->assertStatus(200)
            ->assertSee('PKR 8,000')
            ->assertSee('From PKR 85,000')
            ->assertSee('Price on Consultation')
            ->assertSee('Price Not Disclosed')
            ->assertDontSee('PKR 0');
    }

    public function test_unverified_treatments_and_doctors_remain_unpublished_until_approved(): void
    {
        $cat = ServiceCategory::create(['title' => 'Hair Restoration', 'slug' => 'hair-restoration', 'is_active' => true]);
        $webAdmin = $this->makeStaff('Website Administrator', 'webgov@maxcare.test');
        $superAdmin = $this->makeStaff('Super Administrator', 'supergov@maxcare.test');

        // Website Administrator cannot self-publish unverified treatment
        $this->actingAs($webAdmin)->post('/admin/services', [
            'category_id' => $cat->id,
            'title' => 'FUE Hair Restoration',
            'short_description' => 'Unverified draft treatment.',
            'duration_minutes' => 120,
            'price_type' => 'consultation_required',
            'publish_status' => 'published',
            'is_active' => 1,
        ])->assertRedirect();

        $srv = Service::where('title', 'FUE Hair Restoration')->firstOrFail();
        $this->assertSame('pending_review', $srv->publish_status);
        $this->get('/services/hair-restoration/' . $srv->slug)->assertStatus(404);

        // Unverified doctor remains 404 until verified
        $doc = Specialist::create([
            'name' => 'Dr. Pending Clinician',
            'slug' => 'dr-pending-clinician',
            'title' => 'Dermatologist',
            'qualification_summary' => 'MBBS, FCPS',
            'is_active' => true,
            'publish_status' => 'pending_review',
        ]);
        $this->get('/doctors/dr-pending-clinician')->assertStatus(404);

        // Super Administrator / Clinician verifies both
        $this->actingAs($superAdmin)->post('/admin/services/' . $srv->id . '/verify')->assertRedirect();
        $this->actingAs($superAdmin)->post('/admin/doctors/' . $doc->id . '/verify')->assertRedirect();

        $this->get('/services/hair-restoration/' . $srv->slug)->assertStatus(200);
        $this->get('/doctors/dr-pending-clinician')->assertStatus(200);
    }

    public function test_transformation_stores_private_originals_and_handles_consent_withdrawal(): void
    {
        Storage::fake('local');

        $cat = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care', 'is_active' => true]);
        $superAdmin = $this->makeStaff('Super Administrator', 'galleryadmin@maxcare.test');
        $patient = Patient::create([
            'mrn' => 'MC-2026-99001',
            'full_name' => 'Consent Test Patient',
            'phone_e164' => '+923009990001',
            'country_code' => 'PK',
            'patient_type' => 'local',
        ]);

        // Create tiny valid 1x1 PNG uploads
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $beforeTmp = tempnam(sys_get_temp_dir(), 'bef') . '.png';
        $afterTmp = tempnam(sys_get_temp_dir(), 'aft') . '.png';
        file_put_contents($beforeTmp, $pngBytes);
        file_put_contents($afterTmp, $pngBytes);

        $beforeFile = new UploadedFile($beforeTmp, 'before.png', 'image/png', null, true);
        $afterFile = new UploadedFile($afterTmp, 'after.png', 'image/png', null, true);

        $this->actingAs($superAdmin)->post('/admin/gallery', [
            'title' => 'Anterior Composite Restoration',
            'service_category_id' => $cat->id,
            'patient_id' => $patient->id,
            'photo_consent_confirmed' => 1,
            'is_published' => 1,
            'case_summary' => 'Conservative restoration completed in one visit.',
            'before_image' => $beforeFile,
            'after_image' => $afterFile,
            'before_alt_text' => 'Before composite restoration',
            'after_alt_text' => 'After composite restoration',
        ])->assertRedirect();

        $case = BeforeAfterCase::where('title', 'Anterior Composite Restoration')->firstOrFail();
        $this->assertSame('published', $case->publish_status);
        $this->assertNotNull($case->original_before_path);
        $this->assertNotNull($case->original_after_path);
        Storage::disk('local')->assertExists($case->original_before_path);
        Storage::disk('local')->assertExists($case->original_after_path);

        // Visible publicly while consent is active
        $this->get('/transformations')->assertStatus(200)->assertSee('Anterior Composite Restoration');

        // Withdraw consent -> immediately unpublished, consent revoked, public files removed
        $this->actingAs($superAdmin)->post('/admin/gallery/' . $case->id . '/withdraw-consent', [
            'reason' => 'Patient requested removal',
        ])->assertRedirect();

        $case->refresh();
        $this->assertSame('consent_withdrawn', $case->publish_status);
        $this->assertFalse($case->is_published);
        $this->assertNotNull($case->consent_withdrawn_at);
        $this->assertNotNull(PatientConsent::find($case->patient_consent_id)?->revoked_at);
        $this->assertFileDoesNotExist(public_path($case->before_image_path));
        $this->assertFileDoesNotExist(public_path($case->after_image_path));

        // No longer visible on public /transformations (as an unauthenticated public visitor)
        auth()->logout();
        session()->flush();
        $this->get('/transformations')->assertStatus(200)->assertDontSee('Anterior Composite Restoration');
    }
}
