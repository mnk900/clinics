<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Camp;
use App\Models\ClinicSetting;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AiAgentReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    /**
     * Extract and strictly decode all application/ld+json blocks from an HTML string.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractJsonLdNodes(string $html): array
    {
        preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches);
        $this->assertNotEmpty($matches[1], 'Expected at least one application/ld+json script block.');

        $nodes = [];
        foreach ($matches[1] as $rawJson) {
            $decoded = json_decode(trim($rawJson), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame('https://schema.org', $decoded['@context'] ?? null);
            if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
                foreach ($decoded['@graph'] as $node) {
                    $nodes[] = $node;
                }
            } else {
                $nodes[] = $decoded;
            }
        }

        return $nodes;
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<int, string>
     */
    private function collectTypes(array $nodes): array
    {
        $types = [];
        foreach ($nodes as $node) {
            $t = $node['@type'] ?? [];
            foreach ((array) $t as $item) {
                $types[] = (string) $item;
            }
        }

        return array_values(array_unique($types));
    }

    private function seedClinicalFixture(): array
    {
        $category = ServiceCategory::create([
            'title' => 'Dental Care',
            'slug' => 'dental-care',
            'description' => 'Comprehensive restorative and implant dentistry.',
            'is_active' => true,
        ]);

        $publishedService = Service::create([
            'category_id' => $category->id,
            'title' => '3D Guided Dental Implants',
            'slug' => 'dental-implants',
            'short_description' => 'Computer-guided titanium implant restoration.',
            'full_details' => 'Clinical evaluation with CBCT imaging and titanium fixture placement.',
            'price_type' => 'starting_from',
            'starting_price' => 85000,
            'duration_minutes' => 60,
            'is_international_eligible' => true,
            'is_featured' => true,
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $zeroPriceService = Service::create([
            'category_id' => $category->id,
            'title' => 'Complex Smile Rehabilitation',
            'slug' => 'smile-rehab',
            'short_description' => 'Custom full-mouth treatment plan.',
            'full_details' => 'Requires in-person consultation.',
            'price_type' => 'consultation_required',
            'starting_price' => 0,
            'duration_minutes' => 45,
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $draftService = Service::create([
            'category_id' => $category->id,
            'title' => 'Unverified Experimental Procedure',
            'slug' => 'unverified-procedure',
            'short_description' => 'Must never leak publicly.',
            'full_details' => 'Draft only.',
            'price_type' => 'consultation_required',
            'is_active' => true,
            'publish_status' => 'draft',
        ]);

        $publishedDoctor = Specialist::create([
            'name' => 'Dr. Tariq Mehmood',
            'slug' => 'dr-tariq-mehmood',
            'title' => 'Consultant Implantologist',
            'qualification_summary' => 'BDS, FCPS',
            'pmdc_number' => 'PMDC-12345-D',
            'specialization' => 'Oral & Maxillofacial Surgery',
            'bio' => 'Verified specialist in guided implantology.',
            'accepts_international' => true,
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $publishedDoctor->services()->attach($publishedService->id);

        $draftDoctor = Specialist::create([
            'name' => 'Dr. Unpublished Draft',
            'slug' => 'dr-unpublished-draft',
            'title' => 'Pending Review',
            'qualification_summary' => 'Unverified',
            'is_active' => true,
            'publish_status' => 'draft',
        ]);

        Faq::create([
            'scope' => 'general',
            'question' => 'What are Maxcare Clinics operating hours?',
            'answer' => 'Saturday to Thursday from 10:00 AM to 10:00 PM; closed Fridays.',
            'is_active' => true,
        ]);
        Faq::create([
            'scope' => 'service',
            'service_id' => $publishedService->id,
            'question' => 'How long does dental implant placement take?',
            'answer' => 'Initial placement typically takes 60 minutes following CBCT planning.',
            'is_active' => true,
        ]);
        Faq::create([
            'scope' => 'international',
            'question' => 'Can overseas patients get a preliminary quotation before flying?',
            'answer' => 'Yes, upload X-rays securely for a clinician-verified preliminary estimate.',
            'is_active' => true,
        ]);

        // Private patient PHI that must NEVER appear on any AI-agent endpoint
        $patient = Patient::create([
            'mrn' => 'MC-2026-PHI-999',
            'full_name' => 'Secret Patient Confidentiality',
            'phone_e164' => '+923009991111',
            'email' => 'secret.phi@example.test',
        ]);
        Appointment::create([
            'reference_no' => 'APT-PHI-001',
            'patient_id' => $patient->id,
            'service_id' => $publishedService->id,
            'specialist_id' => $publishedDoctor->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'patient_email' => $patient->email,
            'appointment_date' => now()->addDay()->toDateString(),
            'appointment_time_slot' => '11:00 AM',
            'start_time' => '11:00:00',
            'end_time' => '12:00:00',
            'status' => 'confirmed',
        ]);
        Inquiry::create([
            'reference_no' => 'ENQ-PHI-001',
            'patient_id' => $patient->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'email' => $patient->email,
            'message_enc' => 'Private medical complaint that must never leak.',
            'status' => 'new',
        ]);

        $camp = Camp::create([
            'code' => 'CMP-AI-01',
            'slug' => 'rawalpindi-dental-camp',
            'title' => 'Rawalpindi Community Dental Camp',
            'camp_type' => 'dental',
            'venue_name' => 'Satellite Town Hall',
            'venue_address' => '4th Road, Satellite Town',
            'city' => 'Rawalpindi',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'public_qr_token' => 'tok-ai-camp-01',
            'status' => 'published',
        ]);

        return compact('category', 'publishedService', 'zeroPriceService', 'draftService', 'publishedDoctor', 'draftDoctor', 'patient', 'camp');
    }

    public function test_structured_data_json_ld_covers_all_required_schema_types_with_consistent_ids_and_zero_pkr_0(): void
    {
        $f = $this->seedClinicalFixture();

        // 1. Homepage: Organization, MedicalClinic, LocalBusiness, WebSite, WebPage, BreadcrumbList, Service, Physician, FAQPage
        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $homeNodes = $this->extractJsonLdNodes($homeHtml);
        $homeTypes = $this->collectTypes($homeNodes);

        foreach (['Organization', 'MedicalClinic', 'LocalBusiness', 'WebSite', 'WebPage', 'BreadcrumbList', 'Service', 'Physician', 'FAQPage'] as $requiredType) {
            $this->assertContains($requiredType, $homeTypes, "Homepage JSON-LD missing required @type: {$requiredType}");
        }

        // Verify consistent @id references
        $orgNode = collect($homeNodes)->first(fn ($n) => ($n['@type'] ?? null) === 'Organization');
        $clinicNode = collect($homeNodes)->first(fn ($n) => in_array('MedicalClinic', (array) ($n['@type'] ?? []), true));
        $websiteNode = collect($homeNodes)->first(fn ($n) => ($n['@type'] ?? null) === 'WebSite');
        $webpageNode = collect($homeNodes)->first(fn ($n) => ($n['@type'] ?? null) === 'WebPage');

        $this->assertStringEndsWith('/#organization', $orgNode['@id']);
        $this->assertStringEndsWith('/#clinic', $clinicNode['@id']);
        $this->assertSame($orgNode['@id'], $clinicNode['parentOrganization']['@id']);
        $this->assertSame($orgNode['@id'], $websiteNode['publisher']['@id']);
        $this->assertSame($websiteNode['@id'], $webpageNode['isPartOf']['@id']);
        $this->assertSame($clinicNode['@id'], $webpageNode['about']['@id']);

        // 2. Treatment detail page: MedicalProcedure + Service + FAQPage
        $srvHtml = $this->get('/services/dental-care/dental-implants')->assertStatus(200)->getContent();
        $srvNodes = $this->extractJsonLdNodes($srvHtml);
        $srvTypes = $this->collectTypes($srvNodes);
        $this->assertContains('MedicalProcedure', $srvTypes);
        $this->assertContains('Service', $srvTypes);
        $this->assertContains('FAQPage', $srvTypes);

        $serviceOfferNode = collect($srvNodes)->first(fn ($n) => ($n['@type'] ?? null) === 'Service');
        $this->assertSame('85000.00', $serviceOfferNode['offers']['price'] ?? null);
        $this->assertSame('PKR', $serviceOfferNode['offers']['priceCurrency'] ?? null);

        // Zero-price consultation-required treatment must NEVER emit an Offer with price 0
        $zeroHtml = $this->get('/services/dental-care/smile-rehab')->assertStatus(200)->getContent();
        $zeroNodes = $this->extractJsonLdNodes($zeroHtml);
        $zeroServiceNode = collect($zeroNodes)->first(fn ($n) => ($n['@type'] ?? null) === 'Service');
        $this->assertArrayNotHasKey('offers', $zeroServiceNode);

        // 3. Doctor profile page: Physician referencing #clinic
        $docHtml = $this->get('/doctors/dr-tariq-mehmood')->assertStatus(200)->getContent();
        $docNodes = $this->extractJsonLdNodes($docHtml);
        $physicianNode = collect($docNodes)->first(fn ($n) => ($n['@type'] ?? null) === 'Physician');
        $this->assertNotNull($physicianNode);
        $this->assertSame('Dr. Tariq Mehmood', $physicianNode['name']);
        $this->assertSame($clinicNode['@id'], $physicianNode['worksFor']['@id']);

        // 4. International FAQs page: FAQPage
        $intlFaqHtml = $this->get('/international/faqs')->assertStatus(200)->getContent();
        $intlFaqTypes = $this->collectTypes($this->extractJsonLdNodes($intlFaqHtml));
        $this->assertContains('FAQPage', $intlFaqTypes);
    }

    public function test_same_as_governance_never_invents_profiles_and_emits_verified_urls_when_configured(): void
    {
        // Default unconfigured state: ZERO invented social or directory URLs
        $homeNodesDefault = $this->extractJsonLdNodes($this->get('/')->assertStatus(200)->getContent());
        $orgDefault = collect($homeNodesDefault)->first(fn ($n) => ($n['@type'] ?? null) === 'Organization');
        $clinicDefault = collect($homeNodesDefault)->first(fn ($n) => in_array('MedicalClinic', (array) ($n['@type'] ?? []), true));
        $this->assertArrayNotHasKey('sameAs', $orgDefault);
        $this->assertArrayNotHasKey('sameAs', $clinicDefault);

        // Admin saves verified external URLs via Settings UI
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'settings@maxcare.test',
            'password' => Hash::make('StrongPass!2026#'),
            'is_active' => true,
        ]);
        $admin->assignRole('Super Administrator');

        // Reject non-HTTPS / invalid sameAs URL
        $this->actingAs($admin)->post('/admin/settings', [
            'site_tagline' => 'Care Comes First, Confidence Follows.',
            'phone_mobile' => '+92 300 0559132',
            'phone_whatsapp' => '923000559132',
            'clinic_email' => 'info@maxcareclinics.pk',
            'address_street' => 'Plot #153B, Satellite Town, Rawalpindi',
            'google_maps_embed' => 'https://maps.google.com/maps?q=33.6331,73.0664&z=16&output=embed',
            'verified_same_as_urls' => 'http://insecure-profile.example/maxcare',
        ])->assertSessionHasErrors('verified_same_as_urls');

        // Accept valid verified HTTPS URLs
        $this->actingAs($admin)->post('/admin/settings', [
            'site_tagline' => 'Care Comes First, Confidence Follows.',
            'phone_mobile' => '+92 300 0559132',
            'phone_whatsapp' => '923000559132',
            'clinic_email' => 'info@maxcareclinics.pk',
            'address_street' => 'Plot #153B, Satellite Town, Rawalpindi',
            'google_maps_embed' => 'https://maps.google.com/maps?q=33.6331,73.0664&z=16&output=embed',
            'verified_same_as_urls' => "https://www.instagram.com/maxcareclinics.official\nhttps://www.facebook.com/maxcareclinics.official",
        ])->assertRedirect();

        $homeNodesVerified = $this->extractJsonLdNodes($this->get('/')->assertStatus(200)->getContent());
        $orgVerified = collect($homeNodesVerified)->first(fn ($n) => ($n['@type'] ?? null) === 'Organization');
        $clinicVerified = collect($homeNodesVerified)->first(fn ($n) => in_array('MedicalClinic', (array) ($n['@type'] ?? []), true));

        $expectedSameAs = [
            'https://www.instagram.com/maxcareclinics.official',
            'https://www.facebook.com/maxcareclinics.official',
        ];
        $this->assertSame($expectedSameAs, $orgVerified['sameAs'] ?? null);
        $this->assertSame($expectedSameAs, $clinicVerified['sameAs'] ?? null);
    }

    public function test_trust_pages_are_linked_from_homepage_and_footer_and_return_200(): void
    {
        $home = $this->get('/')->assertStatus(200);

        foreach ([
            route('about.index'),
            route('contact.index'),
            route('legal.privacy'),
            route('legal.terms-conditions'),
            route('legal.disclaimer'),
        ] as $trustUrl) {
            $home->assertSee($trustUrl, false);
            $this->get($trustUrl)->assertStatus(200);
        }
    }

    public function test_markdown_content_negotiation_explicit_md_routes_llms_txt_link_headers_and_zero_phi(): void
    {
        $this->seedClinicalFixture();

        // 1. Standard browser request receives HTML + RFC 8288 Link headers + Vary: Accept
        $htmlRes = $this->withHeaders(['Accept' => 'text/html,application/xhtml+xml,*/*;q=0.8'])->get('/');
        $htmlRes->assertStatus(200);
        $this->assertStringContainsString('text/html', (string) $htmlRes->headers->get('Content-Type'));
        $this->assertStringContainsString('Accept', (string) $htmlRes->headers->get('Vary'));

        $linkHeader = (string) $htmlRes->headers->get('Link');
        $this->assertStringContainsString('/index.md>; rel="alternate"; type="text/markdown"', $linkHeader);
        $this->assertStringContainsString('/llms.txt>; rel="describedby"; type="text/plain"', $linkHeader);
        $this->assertStringContainsString('/llms-full.txt>; rel="describedby"; type="text/plain"', $linkHeader);
        $this->assertStringContainsString('/.well-known/mcp/server-card.json>; rel="service-desc"; type="application/json"', $linkHeader);
        $this->assertStringContainsString('/sitemap.xml>; rel="sitemap"; type="application/xml"', $linkHeader);

        // 2. Accept: text/markdown content negotiation on homepage, treatment, doctor, international
        $mdHome = $this->withHeaders(['Accept' => 'text/markdown'])->get('/');
        $mdHome->assertStatus(200);
        $this->assertStringContainsString('text/markdown', (string) $mdHome->headers->get('Content-Type'));
        $mdHome->assertSee('# Maxcare Clinics — Rawalpindi, Pakistan')
            ->assertSee('Dr. Tariq Mehmood')
            ->assertDontSee('Dr. Unpublished Draft')
            ->assertDontSee('Secret Patient Confidentiality')
            ->assertDontSee('+923009991111')
            ->assertDontSee('MC-2026-PHI-999');

        $mdTreatment = $this->withHeaders(['Accept' => 'text/markdown'])->get('/services/dental-care/dental-implants');
        $mdTreatment->assertStatus(200);
        $this->assertStringContainsString('text/markdown', (string) $mdTreatment->headers->get('Content-Type'));
        $mdTreatment->assertSee('# 3D Guided Dental Implants (Dental Care)');

        // 3. Explicit public .md endpoints
        foreach (['/index.md', '/about.md', '/specialties.md', '/doctors.md', '/services/dental-care/dental-implants.md', '/doctors/dr-tariq-mehmood.md', '/camps.md', '/international.md'] as $mdPath) {
            $res = $this->get($mdPath)->assertStatus(200);
            $this->assertStringContainsString('text/markdown', (string) $res->headers->get('Content-Type'));
            $res->assertDontSee('Secret Patient Confidentiality')->assertDontSee('Dr. Unpublished Draft');
        }

        // Private / unpublished .md endpoints return 404
        $this->get('/admin.md')->assertStatus(404);
        $this->get('/doctors/dr-unpublished-draft.md')->assertStatus(404);
        $this->get('/services/dental-care/unverified-procedure.md')->assertStatus(404);

        // 4. /llms.txt and /llms-full.txt
        $llms = $this->get('/llms.txt')->assertStatus(200);
        $this->assertStringContainsString('text/plain', (string) $llms->headers->get('Content-Type'));
        $llms->assertSee('/.well-known/mcp/server-card.json')
            ->assertSee('/api/mcp')
            ->assertDontSee('Secret Patient Confidentiality');

        $llmsFull = $this->get('/llms-full.txt')->assertStatus(200);
        $llmsFull->assertSee('3D Guided Dental Implants')
            ->assertSee('Dr. Tariq Mehmood')
            ->assertDontSee('Unverified Experimental Procedure')
            ->assertDontSee('Dr. Unpublished Draft')
            ->assertDontSee('Secret Patient Confidentiality');

        // 5. Private /login must NOT emit public AI Link headers or Markdown
        $loginRes = $this->withHeaders(['Accept' => 'text/markdown'])->get('/login');
        $loginRes->assertStatus(200);
        $this->assertStringContainsString('text/html', (string) $loginRes->headers->get('Content-Type'));
        $this->assertNull($loginRes->headers->get('Link'));
    }

    public function test_webmcp_progressive_enhancement_and_public_api_contract(): void
    {
        $this->seedClinicalFixture();

        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('js/maxcare-webmcp.js', false)
            ->assertSee('toolname="check_appointment_slots_form"', false)
            ->assertSee('tooldescription="', false);

        $script = file_get_contents(public_path('js/maxcare-webmcp.js'));
        $this->assertIsString($script);
        $this->assertStringContainsString('navigator.modelContext', $script);
        $this->assertStringContainsString('document.modelContext', $script);
        $this->assertStringContainsString('registerTool', $script);
        $this->assertStringContainsString('get_clinic_profile', $script);
        $this->assertStringContainsString('list_treatments', $script);
        $this->assertStringContainsString('list_specialists', $script);
        $this->assertStringContainsString('check_appointment_slots', $script);
        $this->assertStringContainsString('list_medical_camps', $script);

        // Public APIs backing WebMCP strictly hide unpublished drafts and PHI
        $docsApi = $this->getJson('/api/v1/public/doctors')->assertStatus(200);
        $docsApi->assertSee('Dr. Tariq Mehmood')->assertDontSee('Dr. Unpublished Draft')->assertDontSee('Secret Patient Confidentiality');
    }

    public function test_mcp_server_card_and_real_streamable_http_mcp_endpoint_zero_phi(): void
    {
        $this->seedClinicalFixture();

        // 1. Validate /.well-known/mcp/server-card.json
        $cardRes = $this->get('/.well-known/mcp/server-card.json')->assertStatus(200);
        $this->assertStringContainsString('application/json', (string) $cardRes->headers->get('Content-Type'));
        $card = $cardRes->json();

        $this->assertSame('https://static.modelcontextprotocol.io/schemas/v1/server-card.schema.json', $card['$schema'] ?? null);
        $this->assertSame('pk.maxcareclinics/public-clinic-mcp', $card['name'] ?? null);
        $this->assertSame('1.0.0', $card['version'] ?? null);
        $this->assertSame(url('/api/mcp'), $card['endpoint'] ?? null);
        $this->assertSame('streamable-http', $card['transport'] ?? null);
        $this->assertTrue($card['capabilities']['tools'] ?? false);
        $this->assertTrue($card['capabilities']['resources'] ?? false);
        $this->assertFalse($card['capabilities']['prompts'] ?? true);
        $this->assertSame('streamable-http', $card['remotes'][0]['type'] ?? null);
        $this->assertSame(url('/api/mcp'), $card['remotes'][0]['url'] ?? null);

        // 2. Real MCP JSON-RPC 2.0: initialize
        $init = $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => ['protocolVersion' => '2025-11-25'],
        ])->assertStatus(200)->json();
        $this->assertSame('2025-11-25', $init['result']['protocolVersion'] ?? null);
        $this->assertSame('pk.maxcareclinics/public-clinic-mcp', $init['result']['serverInfo']['name'] ?? null);

        // 3. notifications/initialized -> 202 Accepted
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'method' => 'notifications/initialized',
        ])->assertStatus(202);

        // 4. tools/list
        $toolsRes = $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
        ])->assertStatus(200)->json();
        $toolNames = array_column($toolsRes['result']['tools'] ?? [], 'name');
        $this->assertContains('get_clinic_profile', $toolNames);
        $this->assertContains('search_treatments', $toolNames);
        $this->assertContains('list_specialists', $toolNames);
        $this->assertContains('check_appointment_slots', $toolNames);
        $this->assertContains('list_medical_camps', $toolNames);
        $this->assertContains('list_faqs', $toolNames);

        // 5. tools/call: search_treatments (returns published, hides draft & PHI)
        $searchCall = $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 3,
            'method' => 'tools/call',
            'params' => ['name' => 'search_treatments', 'arguments' => ['category' => 'dental-care']],
        ])->assertStatus(200);
        $searchCall->assertSee('3D Guided Dental Implants')
            ->assertDontSee('Unverified Experimental Procedure')
            ->assertDontSee('Secret Patient Confidentiality');

        // 6. tools/call: list_specialists (returns published, hides draft)
        $docCall = $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 4,
            'method' => 'tools/call',
            'params' => ['name' => 'list_specialists', 'arguments' => []],
        ])->assertStatus(200);
        $docCall->assertSee('Dr. Tariq Mehmood')->assertDontSee('Dr. Unpublished Draft');

        // 7. tools/call: check_appointment_slots (valid & invalid date validation)
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 5,
            'method' => 'tools/call',
            'params' => ['name' => 'check_appointment_slots', 'arguments' => ['date' => now()->addDay()->toDateString()]],
        ])->assertStatus(200)->assertJsonPath('result.isError', false);

        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 6,
            'method' => 'tools/call',
            'params' => ['name' => 'check_appointment_slots', 'arguments' => ['date' => 'not-a-date']],
        ])->assertStatus(200)->assertJsonPath('error.code', -32602);

        // 8. resources/list & resources/read
        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 7,
            'method' => 'resources/list',
        ])->assertStatus(200)->assertSee('maxcare://llms.txt');

        $this->postJson('/api/mcp', [
            'jsonrpc' => '2.0',
            'id' => 8,
            'method' => 'resources/read',
            'params' => ['uri' => 'maxcare://clinic-profile'],
        ])->assertStatus(200)->assertSee('Maxcare Clinics')->assertDontSee('Secret Patient Confidentiality');

        // 9. Error handling: invalid JSON-RPC & unknown method
        $this->postJson('/api/mcp', ['invalid' => true])->assertStatus(400)->assertJsonPath('error.code', -32600);
        $this->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 9, 'method' => 'nonexistent/method'])
            ->assertStatus(200)->assertJsonPath('error.code', -32601);
    }
}
