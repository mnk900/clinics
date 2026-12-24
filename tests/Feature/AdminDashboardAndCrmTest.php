<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Camp;
use App\Models\CampRegistration;
use App\Models\CampStaffAssignment;
use App\Models\EnquiryFollowup;
use App\Models\Inquiry;
use App\Models\InquiryStatusHistory;
use App\Models\InternationalCase;
use App\Models\Patient;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardAndCrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeStaff(string $role, string $email, ?string $name = null): User
    {
        $user = User::create([
            'name' => $name ?? $role,
            'email' => $email,
            'password' => Hash::make('StrongPass!2026#'),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_all_20_admin_navigation_modules_load_for_super_administrator(): void
    {
        $admin = $this->makeStaff('Super Administrator', 'superadmin@maxcare.test');

        $routes = [
            '/admin',
            '/admin/cms',
            '/admin/specialties',
            '/admin/services',
            '/admin/doctors',
            '/admin/gallery',
            '/admin/testimonials',
            '/admin/appointments',
            '/admin/enquiries',
            '/admin/international',
            '/admin/quotations',
            '/admin/camps',
            '/admin/camps/visitors',
            '/scanner',
            '/admin/patients',
            '/admin/notifications',
            '/admin/reports',
            '/admin/users',
            '/admin/roles',
            '/admin/audit-logs',
            '/admin/settings',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        }

        // Verify all 20 required navigation labels appear in the sidebar
        $dashboard = $this->actingAs($admin)->get('/admin');
        $dashboard->assertStatus(200);
        foreach ([
            'Dashboard',
            'Website Management',
            'Specialties',
            'Treatments',
            'Doctors',
            'Patient Transformations',
            'Testimonials',
            'Local Appointments',
            'International Patients',
            'Treatment Quotations',
            'Medical Camps',
            'Camp Registrations',
            'QR Scanner',
            'Patient Records',
            'Notifications',
            'Reports',
            'User Management',
            'Roles &amp; Permissions',
            'Audit Logs',
            'System Settings',
        ] as $navLabel) {
            $dashboard->assertSee($navLabel, false);
        }
    }

    public function test_dashboard_kpis_and_backend_filters_are_real_database_driven(): void
    {
        $admin = $this->makeStaff('Super Administrator', 'kpiadmin@maxcare.test');

        $cat = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care', 'is_active' => true]);
        $service = Service::create([
            'category_id' => $cat->id,
            'title' => 'Dental Implants',
            'slug' => 'dental-implants',
            'short_description' => 'Implant placement and crown restoration.',
            'full_details' => 'Clinical evaluation and guided implant placement.',
            'price_type' => 'consultation_required',
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $docA = Specialist::create([
            'name' => 'Dr. Alpha',
            'slug' => 'dr-alpha',
            'title' => 'Implantologist',
            'qualification_summary' => 'BDS, FCPS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $docB = Specialist::create([
            'name' => 'Dr. Beta',
            'slug' => 'dr-beta',
            'title' => 'Dermatologist',
            'qualification_summary' => 'MBBS, FCPS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $patient = Patient::create([
            'mrn' => 'MC-2026-000101',
            'full_name' => 'Ayesha Khan',
            'phone_e164' => '+923001112233',
            'email' => 'ayesha@example.test',
        ]);

        // 2 inquiries: 1 new (today), 1 old (45 days ago) in_progress with due follow-up
        Inquiry::create([
            'reference_no' => 'ENQ-TEST-01',
            'patient_id' => $patient->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'service_id' => $service->id,
            'source_channel' => 'website',
            'enquiry_type' => 'clinical',
            'priority' => 'high',
            'status' => 'new',
        ]);
        $oldInq = Inquiry::create([
            'reference_no' => 'ENQ-TEST-02',
            'patient_id' => $patient->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'source_channel' => 'whatsapp',
            'enquiry_type' => 'pricing',
            'priority' => 'normal',
            'status' => 'in_progress',
            'next_followup_at' => now()->subHour(),
        ]);
        Inquiry::where('id', $oldInq->id)->update(['created_at' => now()->subDays(45)]);

        // 2 appointments: 1 pending today (docA), 1 confirmed today (docB)
        Appointment::create([
            'reference_no' => 'APT-TEST-01',
            'patient_id' => $patient->id,
            'service_id' => $service->id,
            'specialist_id' => $docA->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'patient_email' => 'ayesha@example.test',
            'appointment_date' => now()->toDateString(),
            'appointment_time_slot' => '11:00 AM',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'pending',
        ]);
        Appointment::create([
            'reference_no' => 'APT-TEST-02',
            'patient_id' => $patient->id,
            'service_id' => $service->id,
            'specialist_id' => $docB->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'patient_email' => 'ayesha@example.test',
            'appointment_date' => now()->toDateString(),
            'appointment_time_slot' => '12:00 PM',
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
        ]);

        // 1 international case with follow_up_due
        InternationalCase::create([
            'case_no' => 'INT-TEST-01',
            'patient_id' => $patient->id,
            'assigned_specialist_id' => $docA->id,
            'origin_country_code' => 'GB',
            'status' => 'follow_up_due',
        ]);

        // 2 camps, 2 registrations (1 checked in)
        $campA = Camp::create([
            'code' => 'CMP-A',
            'slug' => 'camp-alpha',
            'title' => 'Camp Alpha',
            'camp_type' => 'dental',
            'venue_name' => 'Hall A',
            'venue_address' => 'Main Road',
            'city' => 'Rawalpindi',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'public_qr_token' => 'tok-camp-alpha-1234',
            'status' => 'published',
        ]);
        $campB = Camp::create([
            'code' => 'CMP-B',
            'slug' => 'camp-beta',
            'title' => 'Camp Beta',
            'camp_type' => 'medical',
            'venue_name' => 'Hall B',
            'venue_address' => 'Second Road',
            'city' => 'Islamabad',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'public_qr_token' => 'tok-camp-beta-5678',
            'status' => 'published',
        ]);
        CampRegistration::create([
            'camp_id' => $campA->id,
            'patient_id' => $patient->id,
            'registration_no' => 'REG-A1',
            'registration_source' => 'qr_advance',
            'status' => 'checked_in',
            'checked_in_at' => now(),
            'follow_up_status' => 'follow_up_required',
        ]);
        CampRegistration::create([
            'camp_id' => $campB->id,
            'patient_id' => $patient->id,
            'registration_no' => 'REG-B1',
            'registration_source' => 'walk_in',
            'status' => 'registered',
        ]);

        // All-time unfiltered check
        $resAll = $this->actingAs($admin)->get('/admin');
        $resAll->assertStatus(200);
        $statsAll = $resAll->viewData('stats');
        $this->assertSame(2, $statsAll['total_enquiries']);
        $this->assertSame(1, $statsAll['new_enquiries']);
        $this->assertSame(2, $statsAll['pending_enquiries']);
        $this->assertSame(1, $statsAll['appointments_requested']);
        $this->assertSame(1, $statsAll['confirmed_appointments']);
        $this->assertSame(2, $statsAll['today_appointments']);
        $this->assertSame(1, $statsAll['international_enquiries']);
        $this->assertSame(2, $statsAll['camp_registrations']);
        $this->assertSame(1, $statsAll['camp_attendance']);
        $this->assertSame(3, $statsAll['followups_due']); // 1 CRM + 1 Intl + 1 Camp

        // Backend filter: ?range=7d excludes the 45-day-old inquiry
        $res7d = $this->actingAs($admin)->get('/admin?range=7d');
        $stats7d = $res7d->viewData('stats');
        $this->assertSame(1, $stats7d['total_enquiries']);
        $this->assertSame(2, $stats7d['followups_due']); // old CRM due excluded

        // Backend filter: ?camp_id=campA & ?specialist_id=docA
        $resScoped = $this->actingAs($admin)->get("/admin?camp_id={$campA->id}&specialist_id={$docA->id}");
        $statsScoped = $resScoped->viewData('stats');
        $this->assertSame(1, $statsScoped['camp_registrations']);
        $this->assertSame(1, $statsScoped['camp_attendance']);
        $this->assertSame(1, $statsScoped['appointments_requested']);
        $this->assertSame(0, $statsScoped['confirmed_appointments']);
    }

    public function test_role_specific_dashboards_enforce_least_privilege(): void
    {
        $doctorUser = $this->makeStaff('Doctor/Clinician', 'dr.assigned@maxcare.test', 'Dr. Assigned');
        $campStaff = $this->makeStaff('Camp Registration Staff', 'campop@maxcare.test', 'Camp Operator');
        $marketing = $this->makeStaff('Marketing Manager', 'mkt@maxcare.test', 'Marketing Lead');

        $docAssigned = Specialist::create([
            'user_id' => $doctorUser->id,
            'name' => 'Dr. Assigned',
            'slug' => 'dr-assigned',
            'title' => 'Dental Surgeon',
            'qualification_summary' => 'BDS, RDS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        $docOther = Specialist::create([
            'name' => 'Dr. Unassigned',
            'slug' => 'dr-unassigned',
            'title' => 'Hair Surgeon',
            'qualification_summary' => 'MBBS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $patientSecret = Patient::create([
            'mrn' => 'MC-2026-999111',
            'full_name' => 'Confidential Patient Zebra',
            'phone_e164' => '+923009998877',
        ]);
        $patientOther = Patient::create([
            'mrn' => 'MC-2026-999222',
            'full_name' => 'Other Doctor Patient Omega',
            'phone_e164' => '+923007776655',
        ]);

        $cat = ServiceCategory::create(['title' => 'Dental Care', 'slug' => 'dental-care-rbac', 'is_active' => true]);
        $service = Service::create([
            'category_id' => $cat->id,
            'title' => 'Clinical Consultation',
            'slug' => 'clinical-consultation',
            'short_description' => 'Specialist clinical assessment.',
            'full_details' => 'Comprehensive evaluation.',
            'price_type' => 'consultation_required',
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        Appointment::create([
            'reference_no' => 'APT-DOC-MINE',
            'patient_id' => $patientSecret->id,
            'service_id' => $service->id,
            'specialist_id' => $docAssigned->id,
            'patient_name' => $patientSecret->full_name,
            'patient_phone' => $patientSecret->phone_e164,
            'patient_email' => 'zebra@example.test',
            'appointment_date' => now()->toDateString(),
            'appointment_time_slot' => '11:00 AM',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);
        Appointment::create([
            'reference_no' => 'APT-DOC-OTHER',
            'patient_id' => $patientOther->id,
            'service_id' => $service->id,
            'specialist_id' => $docOther->id,
            'patient_name' => $patientOther->full_name,
            'patient_phone' => $patientOther->phone_e164,
            'patient_email' => 'omega@example.test',
            'appointment_date' => now()->toDateString(),
            'appointment_time_slot' => '12:00 PM',
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
        ]);

        $campAssigned = Camp::create([
            'code' => 'CMP-OP1',
            'slug' => 'camp-op-1',
            'title' => 'Assigned City Camp',
            'camp_type' => 'dental',
            'venue_name' => 'Hall 1',
            'venue_address' => 'Road 1',
            'city' => 'Rawalpindi',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'public_qr_token' => 'tok-camp-op-1',
            'status' => 'published',
        ]);
        $campUnassigned = Camp::create([
            'code' => 'CMP-OP2',
            'slug' => 'camp-op-2',
            'title' => 'Other City Camp',
            'camp_type' => 'dental',
            'venue_name' => 'Hall 2',
            'venue_address' => 'Road 2',
            'city' => 'Lahore',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'public_qr_token' => 'tok-camp-op-2',
            'status' => 'published',
        ]);
        CampStaffAssignment::create(['camp_id' => $campAssigned->id, 'user_id' => $campStaff->id, 'role_at_camp' => 'registration']);
        CampRegistration::create([
            'camp_id' => $campAssigned->id,
            'patient_id' => $patientSecret->id,
            'registration_no' => 'REG-OP-1',
            'registration_source' => 'qr_advance',
            'status' => 'registered',
        ]);
        CampRegistration::create([
            'camp_id' => $campUnassigned->id,
            'patient_id' => $patientOther->id,
            'registration_no' => 'REG-OP-2',
            'registration_source' => 'walk_in',
            'status' => 'registered',
        ]);

        // 1) Doctor/Clinician Dashboard
        $docRes = $this->actingAs($doctorUser)->get('/admin');
        $docRes->assertStatus(200)
            ->assertSee('Assigned Clinical Workspace')
            ->assertSee('Confidential Patient Zebra')
            ->assertDontSee('Other Doctor Patient Omega')
            ->assertDontSee('Website Management');
        $this->assertSame('doctor', $docRes->viewData('roleMode'));
        $this->assertSame(1, $docRes->viewData('stats')['today_appointments']);
        $this->actingAs($doctorUser)->get('/admin/cms')->assertStatus(403);
        $this->actingAs($doctorUser)->get('/admin/users')->assertStatus(403);

        // 2) Camp Registration Staff Dashboard
        $campRes = $this->actingAs($campStaff)->get('/admin');
        $campRes->assertStatus(200)
            ->assertSee('Camp Check-In &amp; Registration Operations', false)
            ->assertSee('Assigned City Camp')
            ->assertDontSee('Other City Camp');
        $this->assertSame('camp_operator', $campRes->viewData('roleMode'));
        $this->assertSame(1, $campRes->viewData('stats')['camp_registrations']);
        $this->actingAs($campStaff)->get('/admin/international')->assertStatus(403);
        $this->actingAs($campStaff)->get('/admin/patients')->assertStatus(403);
        $this->actingAs($campStaff)->get('/admin/users')->assertStatus(403);

        // 3) Marketing Manager Dashboard (Strict Zero-PHI)
        $mktRes = $this->actingAs($marketing)->get('/admin');
        $mktRes->assertStatus(200)
            ->assertSee('Campaign &amp; Content Performance (Non-Clinical)', false)
            ->assertDontSee('Confidential Patient Zebra')
            ->assertDontSee('+923009998877')
            ->assertDontSee('Other Doctor Patient Omega');
        $this->assertSame('marketing', $mktRes->viewData('roleMode'));
        $this->actingAs($marketing)->get('/admin/patients')->assertStatus(403);
        $this->actingAs($marketing)->get('/admin/appointments')->assertStatus(403);
        $this->actingAs($marketing)->get('/admin/enquiries')->assertStatus(403);
        $this->actingAs($marketing)->get('/admin/international')->assertStatus(403);
    }

    public function test_unified_enquiry_crm_search_filters_assignments_notes_history_and_doctor_scoping(): void
    {
        $coordinator = $this->makeStaff('Appointment Coordinator', 'coord@maxcare.test', 'Sara Coordinator');
        $doctorUser = $this->makeStaff('Doctor/Clinician', 'dr.crm@maxcare.test', 'Dr. CRM Clinician');
        $otherDoctor = $this->makeStaff('Doctor/Clinician', 'dr.other@maxcare.test', 'Dr. Other');

        $clinician = Specialist::create([
            'user_id' => $doctorUser->id,
            'name' => 'Dr. CRM Clinician',
            'slug' => 'dr-crm-clinician',
            'title' => 'Orthodontist',
            'qualification_summary' => 'BDS, FCPS Orthodontics',
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        Specialist::create([
            'user_id' => $otherDoctor->id,
            'name' => 'Dr. Other',
            'slug' => 'dr-other',
            'title' => 'Dermatologist',
            'qualification_summary' => 'MBBS, MCPS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $patient = Patient::create([
            'mrn' => 'MC-2026-554433',
            'full_name' => 'Bilal Mahmood',
            'phone_e164' => '+923112233445',
            'email' => 'bilal@example.test',
        ]);

        $enquiry = Inquiry::create([
            'reference_no' => 'ENQ-CRM-777',
            'patient_id' => $patient->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'email' => $patient->email,
            'source_channel' => 'whatsapp',
            'enquiry_type' => 'clinical',
            'priority' => 'high',
            'message_enc' => 'Inquiring about clear aligners timeline.',
            'status' => 'new',
        ]);

        // Search & multi-filter
        $this->actingAs($coordinator)
            ->get('/admin/enquiries?search=ENQ-CRM-777&source_channel=whatsapp&priority=high')
            ->assertStatus(200)
            ->assertSee('ENQ-CRM-777')
            ->assertSee('Bilal Mahmood');

        // Assign BOTH coordinator and clinician
        $this->actingAs($coordinator)
            ->post("/admin/enquiries/{$enquiry->id}/assign", [
                'assigned_to' => $coordinator->id,
                'assigned_clinician_id' => $clinician->id,
                'priority' => 'urgent',
                'note' => 'Routed for orthodontic review',
            ])->assertRedirect();

        $enquiry->refresh();
        $this->assertSame($coordinator->id, $enquiry->assigned_to);
        $this->assertSame($clinician->id, $enquiry->assigned_clinician_id);
        $this->assertSame('assigned', $enquiry->status);
        $this->assertSame('urgent', $enquiry->priority);

        // Add internal note
        $this->actingAs($coordinator)
            ->post("/admin/enquiries/{$enquiry->id}/followups", [
                'channel' => 'internal_note',
                'summary' => 'Patient prefers evening slots after 5 PM.',
                'status' => 'in_progress',
            ])->assertRedirect();

        // Record WhatsApp communication + schedule follow-up
        $nextFollowup = now()->addDay()->format('Y-m-d H:i:s');
        $this->actingAs($coordinator)
            ->post("/admin/enquiries/{$enquiry->id}/followups", [
                'channel' => 'whatsapp',
                'summary' => 'Sent orthodontic consultation details over WhatsApp.',
                'status' => 'awaiting_patient',
                'next_action_at' => $nextFollowup,
            ])->assertRedirect();

        // Update status explicitly
        $this->actingAs($coordinator)
            ->post("/admin/enquiries/{$enquiry->id}/status", [
                'status' => 'converted',
                'note' => 'Patient confirmed consultation booking.',
            ])->assertRedirect();

        $enquiry->refresh();
        $this->assertSame('converted', $enquiry->status);
        $this->assertSame(2, EnquiryFollowup::where('enquiry_id', $enquiry->id)->count());
        $this->assertGreaterThanOrEqual(4, InquiryStatusHistory::where('inquiry_id', $enquiry->id)->count());

        // Workbench page displays communication history, internal notes, and status history
        $this->actingAs($coordinator)
            ->get("/admin/enquiries/{$enquiry->id}")
            ->assertStatus(200)
            ->assertSee('ENQ-CRM-777')
            ->assertSee('Patient prefers evening slots after 5 PM.')
            ->assertSee('Sent orthodontic consultation details over WhatsApp.')
            ->assertSee('Patient confirmed consultation booking.');

        // Assigned doctor can view; unassigned doctor is blocked (403)
        $this->actingAs($doctorUser)->get("/admin/enquiries/{$enquiry->id}")->assertStatus(200);
        $this->actingAs($otherDoctor)->get("/admin/enquiries/{$enquiry->id}")->assertStatus(403);
    }

    public function test_roles_and_permissions_matrix_can_be_updated_by_super_admin(): void
    {
        $admin = $this->makeStaff('Super Administrator', 'rbacadmin@maxcare.test');
        $reportingRole = Role::where('name', 'Reporting Officer')->firstOrFail();

        $this->actingAs($admin)->get('/admin/roles')->assertStatus(200)->assertSee('Reporting Officer');

        $this->actingAs($admin)->post("/admin/roles/{$reportingRole->id}/permissions", [
            'permissions' => ['dashboard.view', 'reports.operational_aggregated'],
        ])->assertRedirect();

        $reportingRole->refresh();
        $this->assertTrue($reportingRole->hasPermissionTo('reports.operational_aggregated'));
        $this->assertFalse($reportingRole->hasPermissionTo('patients.clinical_phi.view_edit'));
    }
}
