<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\BeforeAfterCase;
use App\Models\ClinicHour;
use App\Models\ClinicSetting;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles & Permissions
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin']);
        $receptionistRole = Role::firstOrCreate(['name' => 'Clinic Staff / Receptionist']);
        $doctorRole = Role::firstOrCreate(['name' => 'Doctor']);
        $patientRole = Role::firstOrCreate(['name' => 'Patient']);

        // 2. Users
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@maxcareclinics.pk'],
            [
                'name' => 'Dr. Maxcare Admin',
                'password' => Hash::make('password'),
            ]
        );
        $adminUser->assignRole($superAdminRole);

        $receptionUser = User::updateOrCreate(
            ['email' => 'reception@maxcareclinics.pk'],
            [
                'name' => 'Rawalpindi Desk Receptionist',
                'password' => Hash::make('password'),
            ]
        );
        $receptionUser->assignRole($receptionistRole);

        $doctorUser = User::updateOrCreate(
            ['email' => 'doctor@maxcareclinics.pk'],
            [
                'name' => 'Dr. Farhan Ali',
                'password' => Hash::make('password'),
            ]
        );
        $doctorUser->assignRole($doctorRole);

        // 3. Dynamic Clinic Contact & Location Settings
        $settings = [
            [
                'key' => 'phone_mobile',
                'label' => 'Primary Mobile Number',
                'value' => '+92 300 0000000',
                'group' => 'contact',
                'type' => 'tel'
            ],
            [
                'key' => 'phone_whatsapp',
                'label' => 'WhatsApp Contact Number',
                'value' => '923000000000',
                'group' => 'contact',
                'type' => 'tel'
            ],
            [
                'key' => 'phone_landline',
                'label' => 'Clinic Landline Number',
                'value' => '+92 51 4900123',
                'group' => 'contact',
                'type' => 'tel'
            ],
            [
                'key' => 'email_primary',
                'label' => 'Official Email Address',
                'value' => 'info@maxcareclinics.pk',
                'group' => 'contact',
                'type' => 'email'
            ],
            [
                'key' => 'address_street',
                'label' => 'Rawalpindi Clinic Address',
                'value' => 'Plot #153B, 4th Road, Satellite Town, Chandni Chowk, Rawalpindi, Punjab 46000, PK',
                'group' => 'location',
                'type' => 'textarea'
            ],
            [
                'key' => 'google_maps_embed',
                'label' => 'Google Maps Embed URL',
                'value' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3321.439055420239!2d73.0642!3d33.6331!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x38df949c8f000000%3A0x0!2zMzPCsDM3JzffTiA3M8KwMDMnNTEuOCJF!5e0!3m2!1sen!2spk!4v1680000000000!5m2!1sen!2spk',
                'group' => 'location',
                'type' => 'url'
            ],
            [
                'key' => 'operating_hours_weekdays',
                'label' => 'Weekday Operating Hours',
                'value' => 'Monday – Saturday: 10:00 AM – 8:00 PM',
                'group' => 'hours',
                'type' => 'text'
            ],
            [
                'key' => 'operating_hours_sunday',
                'label' => 'Sunday Schedule',
                'value' => 'Sunday: Closed',
                'group' => 'hours',
                'type' => 'text'
            ],
            [
                'key' => 'site_logo',
                'label' => 'Website Brand Logo Image',
                'value' => 'images/logo.png',
                'group' => 'branding',
                'type' => 'image'
            ],
            [
                'key' => 'site_tagline',
                'label' => 'Clinic Tagline / Slogan',
                'value' => 'Care Comes First, Confidence Follows.',
                'group' => 'branding',
                'type' => 'text'
            ]
        ];

        foreach ($settings as $setting) {
            ClinicSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // 4. Specialists
        $drFarhan = Specialist::updateOrCreate(
            ['slug' => 'dr-farhan-ali'],
            [
                'name' => 'Dr. Farhan Ali',
                'title' => 'Chief Hair Transplant Surgeon & Aesthetic Specialist',
                'qualification_summary' => 'MBBS, FCPS (Surgery), Diplomate ABHRT (USA)',
                'bio' => 'Dr. Farhan Ali has performed over 3,500 successful FUE hair restoration procedures and non-surgical aesthetic enhancements with natural-looking precision.',
                'avatar_path' => 'images/doctors/dr-farhan.svg',
                'is_active' => true,
            ]
        );

        $drSara = Specialist::updateOrCreate(
            ['slug' => 'dr-sara-khan'],
            [
                'name' => 'Dr. Sara Khan',
                'title' => 'Senior Cosmetic Dentist & Smile Design Expert',
                'qualification_summary' => 'BDS, RDS, Fellowship in Aesthetic Dentistry (UK)',
                'bio' => 'Specializing in Hollywood Smile porcelain veneers, dental implants, and invisible aligners with 12+ years of clinical perfection.',
                'avatar_path' => 'images/doctors/dr-sara.svg',
                'is_active' => true,
            ]
        );

        $drHamza = Specialist::updateOrCreate(
            ['slug' => 'dr-hamza-malik'],
            [
                'name' => 'Dr. Hamza Malik',
                'title' => 'Consultant Dermatologist & Laser Physician',
                'qualification_summary' => 'MBBS, MCPS (Dermatology), Certified Laser Specialist',
                'bio' => 'Expert in advanced anti-aging treatments, HydraFacial MD, chemical peels, and acne scar revision.',
                'avatar_path' => 'images/doctors/dr-hamza.svg',
                'is_active' => true,
            ]
        );

        // 5. Service Categories
        $dentalCat = ServiceCategory::updateOrCreate(
            ['slug' => 'dental-care'],
            [
                'title' => 'Advanced Dental Care',
                'description' => 'Comprehensive restorative and aesthetic dentistry using state-of-the-art 3D digital imaging.',
                'icon' => 'smile',
                'is_active' => true,
            ]
        );

        $aestheticCat = ServiceCategory::updateOrCreate(
            ['slug' => 'aesthetics-dermatology'],
            [
                'title' => 'Aesthetics & Dermatology',
                'description' => 'Medical-grade skin resurfacing, anti-aging therapies, and flawless cosmetic treatments.',
                'icon' => 'sparkles',
                'is_active' => true,
            ]
        );

        $hairCat = ServiceCategory::updateOrCreate(
            ['slug' => 'hair-restoration'],
            [
                'title' => 'Hair Restoration',
                'description' => 'Surgical FUE hair transplants, PRP therapy, and high-density beard & eyebrow restoration.',
                'icon' => 'scissors',
                'is_active' => true,
            ]
        );

        // 6. Services
        $s1 = Service::updateOrCreate(
            ['slug' => 'hollywood-smile-veneers'],
            [
                'category_id' => $dentalCat->id,
                'title' => 'Hollywood Smile Veneers',
                'short_description' => 'Transform your smile with custom ultra-thin porcelain veneers crafted for perfection.',
                'full_details' => 'Our Hollywood Smile design process utilizes digital smile simulation to craft customized porcelain veneers that correct color, shape, alignment, and gaps with maximum natural aesthetic appeal.',
                'benefits_json' => ['Stain-Resistant Porcelain', 'Natural Translucency', '10+ Year Durability', 'Minimal Enamel Preparation'],
                'duration_minutes' => 45,
                'starting_price' => 15000.00,
                'image_path' => 'images/cases/smile-after.svg',
                'is_featured' => true,
                'is_active' => true,
            ]
        );

        $s2 = Service::updateOrCreate(
            ['slug' => '3d-titanium-dental-implants'],
            [
                'category_id' => $dentalCat->id,
                'title' => '3D Titanium Dental Implants',
                'short_description' => 'Permanent, natural-looking replacement for missing teeth using medical titanium implants.',
                'full_details' => 'Restore full chewing power and natural jaw structure with precision computer-guided implant placement.',
                'benefits_json' => ['Lifetime Structural Warranty', 'Zero Damage to Adjacent Teeth', 'Natural Mastication', 'Computer-Guided Placement'],
                'duration_minutes' => 60,
                'starting_price' => 45000.00,
                'image_path' => 'images/cases/smile-before.svg',
                'is_featured' => true,
                'is_active' => true,
            ]
        );

        $s3 = Service::updateOrCreate(
            ['slug' => 'clear-invisible-aligners'],
            [
                'category_id' => $dentalCat->id,
                'title' => 'Clear Invisible Aligners',
                'short_description' => 'Straighten your teeth comfortably without metal braces using custom 3D aligners.',
                'full_details' => 'Removable, comfortable, and virtually invisible aligner trays tailored for adults and teens.',
                'benefits_json' => ['100% Discreet', 'Removable for Meals', 'Faster Results than Braces', 'Pain-Free Technology'],
                'duration_minutes' => 30,
                'starting_price' => 85000.00,
                'is_featured' => false,
                'is_active' => true,
            ]
        );

        $s4 = Service::updateOrCreate(
            ['slug' => 'medical-hydrafacial-md'],
            [
                'category_id' => $aestheticCat->id,
                'title' => 'Medical HydraFacial MD',
                'short_description' => 'Patented 6-step deep cleansing, vortex extraction, and intense hyaluronic serum infusion.',
                'full_details' => 'Instantly detoxify, unclog pores, hydrate, and brighten your complexion with no downtime.',
                'benefits_json' => ['Immediate Radiant Glow', 'Extracts Blackheads & Impurities', 'Deep Cellular Hydration', 'Zero Recovery Downtime'],
                'duration_minutes' => 45,
                'starting_price' => 12000.00,
                'image_path' => 'images/cases/facial-after.svg',
                'is_featured' => true,
                'is_active' => true,
            ]
        );

        $s5 = Service::updateOrCreate(
            ['slug' => 'anti-aging-botox-fillers'],
            [
                'category_id' => $aestheticCat->id,
                'title' => 'Anti-Aging Botox & Fillers',
                'short_description' => 'Smooth fine lines, restore youthful volume, and refine facial contours with FDA-approved products.',
                'full_details' => 'Targeted micro-injections administered by certified cosmetic doctors for subtle, natural refreshment.',
                'benefits_json' => ['Smooths Forehead Lines & Crow Feet', 'Restores Cheek & Lip Volume', 'FDA-Approved Formulations', 'Quick 20-Minute Procedure'],
                'duration_minutes' => 30,
                'starting_price' => 25000.00,
                'is_featured' => true,
                'is_active' => true,
            ]
        );

        $s6 = Service::updateOrCreate(
            ['slug' => 'co2-fractional-laser-resurfacing'],
            [
                'category_id' => $aestheticCat->id,
                'title' => 'CO2 Fractional Laser Resurfacing',
                'short_description' => 'Advanced collagen induction therapy for deep acne scars, pigmentation, and skin tightening.',
                'full_details' => 'State-of-the-art fractional laser technology that stimulates new collagen synthesis for smoother skin texture.',
                'benefits_json' => ['Erases Acne Scars', 'Tightens Sagging Skin', 'Evens Hyperpigmentation', 'Stimulates Fresh Collagen'],
                'duration_minutes' => 60,
                'starting_price' => 18000.00,
                'image_path' => 'images/cases/facial-before.svg',
                'is_featured' => false,
                'is_active' => true,
            ]
        );

        $s7 = Service::updateOrCreate(
            ['slug' => 'fue-micro-sapphire-hair-transplant'],
            [
                'category_id' => $hairCat->id,
                'title' => 'FUE Micro Sapphire Hair Transplant',
                'short_description' => 'Painless, high-density hair restoration using micro-sapphire blades for natural hairline design.',
                'full_details' => 'Single graft extraction and implantation ensuring maximum graft survival rate and lifelong permanent growth.',
                'benefits_json' => ['Permanent Lifetime Growth', 'Natural Micro-Hairline Design', 'Minimal Scarring', 'Painless Local Anesthesia'],
                'duration_minutes' => 60,
                'starting_price' => 95000.00,
                'image_path' => 'images/cases/hair-after.svg',
                'is_featured' => true,
                'is_active' => true,
            ]
        );

        $s8 = Service::updateOrCreate(
            ['slug' => 'prp-hair-regrowth-therapy'],
            [
                'category_id' => $hairCat->id,
                'title' => 'PRP Hair Regrowth Therapy',
                'short_description' => 'Concentrated autologous platelet-rich plasma therapy to stop hair loss and thicken follicles.',
                'full_details' => 'Uses your body\'s own growth factors to reactivate dormant hair follicles and improve hair density.',
                'benefits_json' => ['Reduces Excessive Hair Fall', 'Thickens Weak Follicles', '100% Autologous & Safe', 'Complements Transplants'],
                'duration_minutes' => 30,
                'starting_price' => 9000.00,
                'image_path' => 'images/cases/hair-before.svg',
                'is_featured' => true,
                'is_active' => true,
            ]
        );

        // 7. Clinic Hours (Mon-Sat 10 AM - 8 PM, Sunday Closed)
        for ($day = 0; $day <= 6; $day++) {
            ClinicHour::updateOrCreate(
                ['day_of_week' => $day],
                [
                    'open_time' => '10:00:00',
                    'close_time' => '20:00:00',
                    'is_closed' => ($day === 0), // Closed on Sunday
                ]
            );
        }

        // 8. Before / After Cases
        BeforeAfterCase::updateOrCreate(
            ['title' => 'FUE Hair Transplant - 3,800 Grafts Transformation'],
            [
                'service_id' => $s7->id,
                'before_image_path' => 'images/cases/hair-before.jpg',
                'after_image_path' => 'images/cases/hair-after.jpg',
                'case_summary' => '32-year-old male patient presenting with Norwood Stage 4 pattern baldness. Achieved dense coverage and natural hairline at 8 months post-op.',
                'is_published' => true,
            ]
        );

        BeforeAfterCase::updateOrCreate(
            ['title' => 'Hollywood Smile Makeover - 20 E-Max Porcelain Veneers'],
            [
                'service_id' => $s1->id,
                'before_image_path' => 'images/cases/smile-before.jpg',
                'after_image_path' => 'images/cases/smile-after.jpg',
                'case_summary' => 'Complete smile renovation correcting severe fluorosis staining and midline asymmetry.',
                'is_published' => true,
            ]
        );

        BeforeAfterCase::updateOrCreate(
            ['title' => 'HydraFacial Glow & Acne Revision Session'],
            [
                'service_id' => $s4->id,
                'before_image_path' => 'images/cases/facial-before.jpg',
                'after_image_path' => 'images/cases/facial-after.jpg',
                'case_summary' => 'Reduction in active congestion and immediate skin illumination post 3-session series.',
                'is_published' => true,
            ]
        );

        // 9. Sample Initial Appointments
        Appointment::updateOrCreate(
            ['reference_no' => 'MCC-20260916-1030'],
            [
                'specialist_id' => $drFarhan->id,
                'service_id' => $s7->id,
                'patient_name' => 'Usman Tariq',
                'patient_phone' => '+92 321 5551234',
                'patient_email' => 'usman.tariq@gmail.com',
                'appointment_date' => now()->addDays(1)->format('Y-m-d'),
                'appointment_time_slot' => '11:00',
                'patient_notes' => 'Interested in hairline consultation for FUE transplant.',
                'status' => 'confirmed',
            ]
        );

        Appointment::updateOrCreate(
            ['reference_no' => 'MCC-20260916-1400'],
            [
                'specialist_id' => $drSara->id,
                'service_id' => $s1->id,
                'patient_name' => 'Ayesha Rehman',
                'patient_phone' => '+92 333 4445566',
                'patient_email' => 'ayesha.rehman@yahoo.com',
                'appointment_date' => now()->addDays(1)->format('Y-m-d'),
                'appointment_time_slot' => '14:30',
                'patient_notes' => 'Veneer smile consultation.',
                'status' => 'pending',
            ]
        );
    }
}
