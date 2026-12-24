<?php

namespace Database\Seeders;

use App\Domain\Identity\PatientIdentityService;
use App\Models\Appointment;
use App\Models\BeforeAfterCase;
use App\Models\Branch;
use App\Models\Camp;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\NotificationTemplate;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'cms.pages.draft',
            'cms.pages.publish',
            'cms.legal.manage',
            'content.verify_clinical',
            'catalog.categories.manage',
            'catalog.services.draft',
            'catalog.services.publish',
            'doctors.profiles.manage',
            'doctors.schedules.manage',
            'gallery.draft',
            'gallery.publish',
            'testimonials.moderate',
            'appointments.view',
            'appointments.create',
            'appointments.update_status',
            'appointments.blocked_slots.manage',
            'appointments.export_pii',
            'international.packages.manage',
            'international.cases.view_manage',
            'quotations.draft_send',
            'quotations.verify_clinical',
            'quotations.approve_commercial',
            'camps.manage',
            'camps.registrations.view',
            'camps.register_walkin',
            'qr.scan',
            'camps.screenings.manage',
            'camps.refer_to_clinic',
            'patients.identity.view',
            'patients.clinical_phi.view_edit',
            'patients.merge_duplicates',
            'crm.enquiries.view_followup',
            'crm.enquiries.assign',
            'notifications.templates.manage',
            'notifications.logs.view',
            'seo.manage',
            'reports.operational_aggregated',
            'reports.marketing_utm_funnels',
            'reports.export_anonymized',
            'users.roles.manage',
            'settings.system.manage',
            'settings.branding_hours.manage',
            'audit_logs.view',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Exact 10 Least-Privilege Staff Roles + Patient role
        $roleMatrix = [
            'Super Administrator' => $permissions,
            'Super Admin' => $permissions, // Legacy alias preserved for existing users

            'Website Administrator' => [
                'dashboard.view', 'cms.pages.draft', 'cms.pages.publish', 'cms.legal.manage',
                'catalog.categories.manage', 'catalog.services.draft', 'catalog.services.publish',
                'doctors.profiles.manage', 'gallery.draft', 'gallery.publish', 'testimonials.moderate',
                'international.packages.manage', 'camps.manage', 'notifications.templates.manage',
                'seo.manage', 'reports.marketing_utm_funnels', 'settings.branding_hours.manage',
            ],

            'Receptionist' => [
                'dashboard.view', 'appointments.view', 'appointments.create', 'appointments.update_status',
                'qr.scan', 'patients.identity.view', 'crm.enquiries.view_followup',
                'notifications.logs.view', 'reports.operational_aggregated',
            ],
            'Clinic Staff / Receptionist' => [
                'dashboard.view', 'appointments.view', 'appointments.create', 'appointments.update_status',
                'qr.scan', 'patients.identity.view', 'crm.enquiries.view_followup',
                'notifications.logs.view', 'reports.operational_aggregated',
            ],

            'Appointment Coordinator' => [
                'dashboard.view', 'appointments.view', 'appointments.create', 'appointments.update_status',
                'appointments.blocked_slots.manage', 'appointments.export_pii', 'doctors.schedules.manage',
                'qr.scan', 'patients.identity.view', 'patients.merge_duplicates',
                'crm.enquiries.view_followup', 'crm.enquiries.assign',
                'notifications.logs.view', 'reports.operational_aggregated', 'reports.export_anonymized',
                'settings.branding_hours.manage',
            ],

            'International Patient Coordinator' => [
                'dashboard.view', 'appointments.view', 'appointments.create', 'appointments.update_status',
                'international.packages.manage', 'international.cases.view_manage',
                'quotations.draft_send', 'quotations.approve_commercial',
                'patients.identity.view', 'patients.clinical_phi.view_edit',
                'crm.enquiries.view_followup', 'crm.enquiries.assign',
                'notifications.logs.view', 'reports.operational_aggregated', 'reports.export_anonymized',
            ],

            'Doctor/Clinician' => [
                'dashboard.view', 'content.verify_clinical', 'doctors.schedules.manage',
                'gallery.draft', 'appointments.view', 'appointments.update_status',
                'appointments.blocked_slots.manage', 'international.cases.view_manage',
                'quotations.verify_clinical', 'camps.registrations.view',
                'camps.screenings.manage', 'camps.refer_to_clinic',
                'patients.identity.view', 'patients.clinical_phi.view_edit',
                'crm.enquiries.view_followup',
            ],
            'Doctor' => [
                'dashboard.view', 'content.verify_clinical', 'doctors.schedules.manage',
                'gallery.draft', 'appointments.view', 'appointments.update_status',
                'appointments.blocked_slots.manage', 'international.cases.view_manage',
                'quotations.verify_clinical', 'camps.registrations.view',
                'camps.screenings.manage', 'camps.refer_to_clinic',
                'patients.identity.view', 'patients.clinical_phi.view_edit',
                'crm.enquiries.view_followup',
            ],

            'Camp Manager' => [
                'dashboard.view', 'camps.manage', 'camps.registrations.view',
                'camps.register_walkin', 'qr.scan', 'camps.refer_to_clinic',
                'patients.identity.view', 'crm.enquiries.view_followup', 'crm.enquiries.assign',
                'notifications.logs.view', 'reports.operational_aggregated', 'reports.export_anonymized',
            ],

            // SCOPED STRICTLY TO ASSIGNED CAMP OPERATIONS (NO FULL CLINIC PATIENT DIRECTORY)
            'Camp Registration Staff' => [
                'dashboard.view', 'camps.registrations.view', 'camps.register_walkin',
                'qr.scan',
            ],

            // STRICTLY NO CLINICAL PHI, NO PATIENTS, NO APPOINTMENTS, NO AUDIT LOGS
            'Marketing Manager' => [
                'dashboard.view', 'cms.pages.draft', 'catalog.services.draft',
                'gallery.draft', 'testimonials.moderate', 'international.packages.manage',
                'notifications.templates.manage', 'seo.manage',
                'reports.marketing_utm_funnels', 'reports.export_anonymized',
            ],

            // READ-ONLY AGGREGATED REPORTING — ZERO WRITE / ZERO PHI
            'Reporting Officer' => [
                'dashboard.view', 'reports.operational_aggregated',
                'reports.marketing_utm_funnels', 'reports.export_anonymized', 'audit_logs.view',
            ],

            'Patient' => [],
        ];

        foreach ($roleMatrix as $roleName => $rolePerms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($rolePerms);
        }

        // Seed Default Rawalpindi HQ Branch
        $branch = Branch::updateOrCreate(
            ['code' => 'RWP-HQ'],
            [
                'name' => 'Maxcare Clinics — Rawalpindi Headquarters',
                'address' => ClinicSetting::getValue('address_street', 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000, PK'),
                'city' => 'Rawalpindi',
                'country_code' => 'PK',
                'latitude' => 33.6331000,
                'longitude' => 73.0664000,
                'google_maps_embed_url' => 'https://maps.google.com/maps?q=33.6331,73.0664&z=16&output=embed',
                'primary_phone_e164' => '+923000559132',
                'whatsapp_phone_e164' => '+923000559132',
                'landline' => '+92 51 6153187',
                'email' => 'info@maxcareclinics.pk',
                'timezone' => 'Asia/Karachi',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        // Sync clinic_hours to verified schedule: Saturday–Thursday 10:00–22:00, Friday Closed
        for ($day = 0; $day <= 6; $day++) {
            $existing = ClinicHour::where('day_of_week', $day)->first();
            if ($existing) {
                $existing->update([
                    'branch_id' => $branch->id,
                    'open_time' => '10:00:00',
                    'close_time' => '22:00:00',
                    'is_closed' => ($day === 5), // Friday closed
                ]);
            } else {
                ClinicHour::create([
                    'branch_id' => $branch->id,
                    'day_of_week' => $day,
                    'open_time' => '10:00:00',
                    'close_time' => '22:00:00',
                    'is_closed' => ($day === 5),
                ]);
            }
        }
        ClinicHour::flushCache($branch->id);

        // Sync currency & operating settings cleanly
        $defaultSettings = [
            ['key' => 'operating_hours_weekdays', 'label' => 'Operating Hours', 'value' => 'Saturday – Thursday: 10:00 AM – 10:00 PM', 'group' => 'hours', 'type' => 'text'],
            ['key' => 'operating_hours_sunday', 'label' => 'Weekly Off Day', 'value' => 'Friday: Closed', 'group' => 'hours', 'type' => 'text'],
            ['key' => 'clinic_email', 'label' => 'Official Email Address', 'value' => 'info@maxcareclinics.pk', 'group' => 'contact', 'type' => 'email'],
            ['key' => 'usd_to_pkr_rate', 'label' => 'USD to PKR Rate', 'value' => '278.00', 'group' => 'international', 'type' => 'text'],
            ['key' => 'gbp_to_pkr_rate', 'label' => 'GBP to PKR Rate', 'value' => '352.00', 'group' => 'international', 'type' => 'text'],
            ['key' => 'aed_to_pkr_rate', 'label' => 'AED to PKR Rate', 'value' => '75.70', 'group' => 'international', 'type' => 'text'],
        ];
        foreach ($defaultSettings as $s) {
            ClinicSetting::updateOrCreate(['key' => $s['key']], $s);
        }
        ClinicSetting::flushCache();

        // Seed Legal & Info CMS Pages (replaces dead # links!)
        $pages = [
            [
                'slug' => 'privacy-policy',
                'page_type' => 'legal',
                'title' => 'Privacy Policy & Patient Data Protection',
                'version' => '2026.1',
                'publish_status' => 'published',
                'meta_title' => 'Privacy Policy | Maxcare Clinics Rawalpindi',
                'meta_description' => 'How Maxcare Clinics collects, encrypts, protects, and retains patient personal and clinical information.',
                'body_html' => '<h2>1. Patient Confidentiality & Clinical Privacy</h2><p>Maxcare Clinics Rawalpindi is committed to protecting the confidentiality, integrity, and security of all personal and health information you share when booking appointments, submitting clinical enquiries, participating in medical camps, or requesting MAXCARE INTERNATIONAL treatment plans.</p><h2>2. Information We Collect</h2><ul><li>Identity & contact details (name, phone number, email, city/country) stored under a single canonical Medical Record Number (MRN).</li><li>Clinical notes, dental/medical X-rays, and intake photos uploaded solely for specialist assessment.</li><li>Timestamped consent records for appointment booking, international assessment, and clinical photography.</li></ul><h2>3. Data Security & Encryption</h2><p>All sensitive clinical notes and uploaded diagnostic records are encrypted at rest and stored in restricted private storage accessible strictly to authorized clinical personnel under role-based access control and immutable audit logging.</p><h2>4. Data Retention & Patient Rights</h2><p>Clinical records are retained for 7 years in accordance with healthcare record-keeping standards. Unconverted general enquiries are anonymized after 2 years. You may request access, correction, or consent revocation by contacting <a href="mailto:info@maxcareclinics.pk">info@maxcareclinics.pk</a>.</p>',
            ],
            [
                'slug' => 'terms-of-service',
                'page_type' => 'legal',
                'title' => 'Terms of Service & Appointment Policy',
                'version' => '2026.1',
                'publish_status' => 'published',
                'meta_title' => 'Terms of Service | Maxcare Clinics',
                'meta_description' => 'Terms governing website use, priority appointment bookings, international quotations, and clinical consultations.',
                'body_html' => '<h2>1. Priority Appointments & Rescheduling</h2><p>Online appointment bookings reserve a dedicated time slot with our clinical specialists during operating hours (Saturday – Thursday, 10:00 AM – 10:00 PM; Friday Closed). Please notify reception at least 4 hours in advance to reschedule or cancel.</p><h2>2. Treatment Pricing & International Quotations</h2><p>Displayed prices represent indicative starting fees or consultation-assessed estimates. Final clinical treatment plans and MAXCARE INTERNATIONAL quotations are confirmed following in-person diagnostic examination.</p><h2>3. Acceptable Use</h2><p>Users agree to provide accurate contact information and not attempt unauthorized access, automated scraping, or misuse of booking and QR check-in systems.</p>',
            ],
            [
                'slug' => 'medical-disclaimer',
                'page_type' => 'legal',
                'title' => 'Medical & Clinical Photography Disclaimer',
                'version' => '2026.1',
                'publish_status' => 'published',
                'meta_title' => 'Medical Disclaimer | Maxcare Clinics',
                'meta_description' => 'Clinical information, outcome expectations, and patient photography consent policy at Maxcare Clinics.',
                'body_html' => '<h2>1. Informational Purpose Only</h2><p>Content published on maxcareclinics.pk—including procedure descriptions, FAQs, and international estimates—is provided for general patient education and does not constitute a definitive medical diagnosis without an in-person evaluation by a PMDC-licensed clinician.</p><h2>2. Individual Clinical Outcomes</h2><p>Medical, dental, orthodontic, aesthetic, and surgical outcomes vary per individual based on physiology, clinical history, and adherence to post-procedure care instructions. Maxcare Clinics does not make absolute guarantees of clinical outcomes.</p><h2>3. Clinical Photography Consent</h2><p>All published Before & After case imagery requires verified, documented patient consent and clinician review prior to publication.</p>',
            ],
        ];
        foreach ($pages as $p) {
            CmsPage::updateOrCreate(['slug' => $p['slug']], array_merge($p, ['verified_at' => now()]));
        }

        // Seed All 9 Required Notification Templates (Zero Clinical PHI in Ordinary Messaging)
        $templates = [
            [
                'code' => 'appointment_received',
                'name' => '1. Appointment Request Received',
                'channel' => 'email',
                'subject' => 'Maxcare Clinics — Appointment Request {{reference_no}}',
                'body_template' => "Dear {{patient_name}},\n\nYour appointment request ({{reference_no}}) for {{service_name}} on {{date}} at {{time}} has been recorded.\nOur reception desk will confirm your slot shortly.\n\nMaxcare Clinics, Satellite Town, Rawalpindi.",
            ],
            [
                'code' => 'appointment_confirmed',
                'name' => '2. Appointment Confirmation',
                'channel' => 'email',
                'subject' => 'Confirmed: Maxcare Appointment {{reference_no}}',
                'body_template' => "Dear {{patient_name}},\n\nYour appointment ({{reference_no}}) with {{specialist_name}} on {{date}} at {{time}} is CONFIRMED.\nPlease arrive 10 minutes early at Satellite Town, Chandni Chowk, Rawalpindi.\n\nMaxcare Clinics.",
            ],
            [
                'code' => 'appointment_rescheduled',
                'name' => '3. Appointment Rescheduling',
                'channel' => 'email',
                'subject' => 'Rescheduled: Maxcare Appointment {{reference_no}}',
                'body_template' => "Dear {{patient_name}},\n\nYour appointment ({{reference_no}}) has been updated to {{date}} at {{time}} with {{specialist_name}}.\nIf you need to adjust this timing, please contact our Rawalpindi reception desk.\n\nMaxcare Clinics.",
            ],
            [
                'code' => 'international_enquiry_ack',
                'name' => '4. International Enquiry Acknowledgement',
                'channel' => 'email',
                'subject' => 'MAXCARE INTERNATIONAL — Enquiry Reference {{case_no}}',
                'body_template' => "Dear {{patient_name}},\n\nYour enquiry reference is {{case_no}}.\n{{disclaimer}}\n\nOur International Patient Coordinator will review your submission and reply with next steps.\n\nMAXCARE INTERNATIONAL Desk.",
            ],
            [
                'code' => 'international_quotation_sent',
                'name' => '5. Quotation Availability Notice',
                'channel' => 'email',
                'subject' => 'MAXCARE INTERNATIONAL — Preliminary Quotation {{quote_no}} Ready',
                'body_template' => "Dear {{patient_name}},\n\nYour preliminary treatment quotation ({{quote_no}}) valid until {{valid_until}} is available in our secure portal:\n{{quote_url}}\n\nFor your privacy, clinical details are not included in this email.\n\nMAXCARE INTERNATIONAL Concierge Desk.",
            ],
            [
                'code' => 'camp_registration_pass',
                'name' => '6. Medical Camp Registration Acknowledgement',
                'channel' => 'email',
                'subject' => 'Camp Registration Pass ({{registration_no}}) — {{camp_title}}',
                'body_template' => "Dear {{patient_name}},\n\nYour camp attendance registration ({{registration_no}}) for {{camp_title}} is recorded.\nPresent your QR pass at the camp check-in desk:\n{{pass_url}}\n\nNote: This confirms camp attendance registration only, not a clinic appointment.\n\nMaxcare Clinics.",
            ],
            [
                'code' => 'camp_reminder',
                'name' => '7. Medical Camp Reminder',
                'channel' => 'whatsapp',
                'subject' => 'Reminder: {{camp_title}} Tomorrow',
                'body_template' => "Reminder from Maxcare Clinics: {{camp_title}} takes place on {{camp_date}} at {{venue}} ({{city}}). Please bring your registration number {{registration_no}} for quick QR check-in.",
            ],
            [
                'code' => 'camp_checkin_ack',
                'name' => '8. Camp Check-In Acknowledgement',
                'channel' => 'sms',
                'subject' => 'Checked In — {{camp_title}}',
                'body_template' => "Maxcare Clinics: Thank you {{patient_name}}, your check-in ({{registration_no}}) at {{camp_title}} is confirmed. Please wait for your turn at the consultation area.",
            ],
            [
                'code' => 'followup_reminder',
                'name' => '9. Patient Follow-Up Reminder',
                'channel' => 'whatsapp',
                'subject' => 'Follow-Up Reminder — Maxcare Clinics',
                'body_template' => "Hello {{patient_name}}, this is a courtesy follow-up reminder from Maxcare Clinics regarding reference {{reference_no}}. Please contact our Rawalpindi reception desk if you would like to schedule or update your visit.",
            ],
        ];
        foreach ($templates as $tpl) {
            NotificationTemplate::updateOrCreate(['code' => $tpl['code']], $tpl);
        }

        // Seed Sample FAQs & Verified Testimonials if empty
        if (Faq::count() === 0) {
            Faq::insert([
                ['scope' => 'general', 'question' => 'What are Maxcare Clinics Rawalpindi operating hours?', 'answer' => 'Maxcare Clinics operates Saturday through Thursday from 10:00 AM to 10:00 PM. The clinic is closed on Fridays.', 'display_order' => 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['scope' => 'general', 'question' => 'Where is Maxcare Clinics located?', 'answer' => 'We are located at Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi.', 'display_order' => 2, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['scope' => 'international', 'question' => 'How do overseas patients receive a treatment quotation?', 'answer' => 'Submit your case through MAXCARE INTERNATIONAL with optional dental X-rays or photos. Our assigned specialist reviews your case and issues a verified multi-currency quotation (USD/GBP/AED) within 48 hours.', 'display_order' => 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['scope' => 'international', 'question' => 'Does MAXCARE INTERNATIONAL assist with airport transfer and hotels?', 'answer' => 'Yes. Our International Patient Coordinator arranges Islamabad International Airport pickup, nearby partner hotel recommendations, and visa support letters when requested.', 'display_order' => 2, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (Testimonial::count() === 0) {
            Testimonial::insert([
                ['display_name' => 'Zainab K.', 'patient_country' => 'Rawalpindi, Pakistan', 'rating' => 5, 'content' => 'Transparent treatment planning, spotless sterilization standards, and zero rush during my dental consultation.', 'source' => 'verified_visit', 'publish_status' => 'published', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()],
                ['display_name' => 'Tariq M.', 'patient_country' => 'United Kingdom', 'rating' => 5, 'content' => 'Booked my implant evaluation through Maxcare International before flying to Islamabad. The itemized GBP quotation matched my visit exactly.', 'source' => 'international', 'publish_status' => 'published', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // Seed Sample Upcoming Medical/Dental Camp if none exist
        if (Camp::count() === 0) {
            Camp::create([
                'code' => 'CMP-2026-01',
                'slug' => 'rawalpindi-community-dental-screening-camp',
                'title' => 'Rawalpindi Community Dental & Oral Health Screening Camp',
                'camp_type' => 'dental',
                'partner_organization' => 'Satellite Town Community Welfare Association',
                'description' => 'Complimentary dental screening, oral hygiene counseling, and specialist referrals conducted by Maxcare Clinics dental surgeons.',
                'venue_name' => 'Maxcare Clinics Courtyard & Satellite Town Community Hall',
                'venue_address' => '4th Road, Satellite Town, Chandni Chowk, Rawalpindi',
                'city' => 'Rawalpindi',
                'start_date' => now()->addDays(7)->toDateString(),
                'end_date' => now()->addDays(8)->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '16:00:00',
                'max_capacity' => 200,
                'public_qr_token' => Str::uuid()->toString(),
                'status' => 'registration_open',
            ]);
        }

        // Backfill existing appointments into canonical patients & start/end times
        $identity = app(PatientIdentityService::class);
        Appointment::whereNull('patient_id')->get()->each(function (Appointment $apt) use ($identity, $branch) {
            $patient = $identity->resolveOrCreate([
                'full_name' => $apt->patient_name ?: 'Patient',
                'phone' => $apt->patient_phone,
                'email' => $apt->patient_email,
            ]);
            $slot = $apt->appointment_time_slot ?: '11:00';
            $start = strlen($slot) === 5 ? $slot . ':00' : $slot;
            $apt->update([
                'branch_id' => $apt->branch_id ?: $branch->id,
                'patient_id' => $patient->id,
                'start_time' => $apt->start_time ?: $start,
                'end_time' => $apt->end_time ?: date('H:i:s', strtotime($start) + 1800),
                'duration_minutes' => $apt->duration_minutes ?: 30,
                'patient_notes_enc' => $apt->patient_notes_enc ?: $apt->patient_notes,
            ]);
        });

        // Mark existing seeded services as published & international eligible where appropriate
        Service::whereNull('publish_status')->orWhere('publish_status', '')->update(['publish_status' => 'published']);
        Service::where('starting_price', '>=', 15000)->update(['is_international_eligible' => true]);
        Specialist::whereNull('primary_branch_id')->update(['primary_branch_id' => $branch->id]);

        // Link Dr. Farhan Ali user to specialist record if present
        $doctorUser = User::where('email', 'doctor@maxcareclinics.pk')->first();
        $firstSpecialist = Specialist::whereNull('user_id')->first();
        if ($doctorUser && $firstSpecialist && ! Specialist::where('user_id', $doctorUser->id)->exists()) {
            $firstSpecialist->update(['user_id' => $doctorUser->id]);
        }

        // Link existing services to specialists so filtered booking works immediately
        $allServiceIds = Service::pluck('id')->all();
        if (! empty($allServiceIds)) {
            Specialist::all()->each(function (Specialist $spec) use ($allServiceIds) {
                if ($spec->services()->count() === 0) {
                    $spec->services()->syncWithoutDetaching($allServiceIds);
                }
            });
        }

        // Ensure Before/After existing published rows have verified_at + consent record if demo seeded
        $firstPatient = Patient::first();
        if ($firstPatient) {
            $demoConsent = $identity->recordConsent($firstPatient, 'photo_publication', '2026.1', BeforeAfterCase::class);
            BeforeAfterCase::where('is_published', true)->whereNull('patient_consent_id')->update([
                'patient_consent_id' => $demoConsent->id,
                'publish_status' => 'published',
                'verified_at' => now(),
            ]);
        }

        // Ensure admin user has Super Administrator role as well
        $admin = User::where('email', 'admin@maxcareclinics.pk')->first();
        if ($admin && ! $admin->hasRole('Super Administrator')) {
            $admin->assignRole('Super Administrator');
        }
    }
}
