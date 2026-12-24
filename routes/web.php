<?php

use App\Http\Controllers\Admin\AccountSecurityController;
use App\Http\Controllers\Admin\AppointmentAdminController;
use App\Http\Controllers\Admin\BlockedSlotAdminController;
use App\Http\Controllers\Admin\CampAdminController;
use App\Http\Controllers\Admin\ClinicSettingAdminController;
use App\Http\Controllers\Admin\CmsAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DoctorAdminController;
use App\Http\Controllers\Admin\EnquiryAdminController;
use App\Http\Controllers\Admin\GalleryAdminController;
use App\Http\Controllers\Admin\InternationalAdminController;
use App\Http\Controllers\Admin\NotificationAdminController;
use App\Http\Controllers\Admin\PatientAdminController;
use App\Http\Controllers\Admin\ReportAdminController;
use App\Http\Controllers\Admin\SecurityAdminController;
use App\Http\Controllers\Admin\ServiceAdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CampController;
use App\Http\Controllers\DesignPreviewController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\InternationalController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\SeoAndAiController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Website, MAXCARE INTERNATIONAL, Medical Camps & SEO/AI Routes
|--------------------------------------------------------------------------
*/

// Public Markdown Alternates (registered before slug model bindings so /{slug}.md never hits 404)
Route::get('/index.md', [SeoAndAiController::class, 'markdown'])->defaults('path', 'index')->name('ai.markdown.home');
Route::get('/{path}.md', [SeoAndAiController::class, 'markdown'])
    ->where('path', '[A-Za-z0-9\-/]+')
    ->name('ai.markdown');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about.index');

Route::get('/specialties', [ServiceController::class, 'index'])->name('specialties.index');
Route::get('/dental-care', [ServiceController::class, 'category'])->defaults('category', 'dental-care')->name('specialties.dental');
Route::get('/aesthetics-dermatology', [ServiceController::class, 'category'])->defaults('category', 'aesthetics-dermatology')->name('specialties.aesthetics');
Route::get('/hair-restoration', [ServiceController::class, 'category'])->defaults('category', 'hair-restoration')->name('specialties.hair');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{category:slug}', [ServiceController::class, 'category'])->name('services.category');
Route::get('/services/{category:slug}/{service:slug}', [ServiceController::class, 'show'])->name('services.show');

Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
Route::get('/specialists', [DoctorController::class, 'index'])->name('specialists.index');
Route::get('/doctors/{specialist:slug}', [DoctorController::class, 'show'])->name('doctors.show');

Route::get('/transformations', [PageController::class, 'transformations'])->name('transformations.index');
Route::get('/testimonials', [PageController::class, 'testimonials'])->name('testimonials.index');
Route::get('/contact', [PageController::class, 'contact'])->name('contact.index');

// Legal & Compliance CMS Pages (Replaces dead # links)
Route::get('/privacy-policy', [PageController::class, 'legal'])->defaults('slug', 'privacy-policy')->name('legal.privacy');
Route::get('/terms-of-service', [PageController::class, 'legal'])->defaults('slug', 'terms-of-service')->name('legal.terms');
Route::get('/terms-and-conditions', [PageController::class, 'legal'])->defaults('slug', 'terms-of-service')->name('legal.terms-conditions');
Route::get('/medical-disclaimer', [PageController::class, 'legal'])->defaults('slug', 'medical-disclaimer')->name('legal.disclaimer');

// Local Appointment Booking & Calendar
Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
Route::get('/booking/{appointment}/ics', [BookingController::class, 'downloadIcs'])->middleware('signed')->name('booking.ics');
Route::get('/api/booking/available-slots', [BookingController::class, 'availableSlots'])->middleware('throttle:60,1')->name('booking.slots');
Route::post('/api/booking/store', [BookingController::class, 'store'])->middleware('throttle:6,1')->name('booking.store');

// Patient Enquiry Intake
Route::post('/inquiry/store', [InquiryController::class, 'store'])->middleware('throttle:6,1')->name('inquiry.store');

// MAXCARE INTERNATIONAL Integrated Portal (8 Public Pages + Tokenized Quotations & Record Upload)
Route::prefix('international')->name('international.')->group(function () {
    Route::get('/', [InternationalController::class, 'index'])->name('index');
    Route::get('/treatments', [InternationalController::class, 'treatments'])->name('treatments');
    Route::get('/how-it-works', [InternationalController::class, 'howItWorks'])->name('how-it-works');
    Route::get('/enquire', [InternationalController::class, 'createEnquiry'])->name('enquire');
    Route::post('/enquire', [InternationalController::class, 'storeEnquiry'])->middleware('throttle:6,1')->name('enquire.store');
    Route::get('/confirmation/{caseNo}', [InternationalController::class, 'confirmation'])->middleware('signed')->name('confirmation');
    Route::post('/records/{caseNo}', [InternationalController::class, 'uploadAdditionalRecords'])->middleware(['signed', 'throttle:10,1'])->name('records.upload');
    Route::get('/consultation', [InternationalController::class, 'consultation'])->name('consultation');
    Route::post('/consultation', [InternationalController::class, 'storeConsultation'])->middleware('throttle:6,1')->name('consultation.store');
    Route::get('/travel-accommodation', [InternationalController::class, 'travel'])->name('travel');
    Route::get('/faqs', [InternationalController::class, 'faqs'])->name('faqs');
    Route::get('/contact', [InternationalController::class, 'contact'])->name('contact');
    Route::get('/quote/{token}', [InternationalController::class, 'showQuotation'])->middleware('throttle:30,1')->name('quote.show');
    Route::get('/quote/{token}/pdf', [InternationalController::class, 'downloadQuotationPdf'])->middleware('throttle:30,1')->name('quote.pdf');
    Route::post('/quote/{token}/respond', [InternationalController::class, 'respondQuotation'])->middleware('throttle:10,1')->name('quote.respond');
});

// Medical & Dental Camps + QR Self-Registration
Route::prefix('camps')->name('camps.')->group(function () {
    Route::get('/', [CampController::class, 'index'])->name('index');
    Route::get('/pass/{registration}', [CampController::class, 'showPass'])->middleware('signed')->name('pass');
    Route::get('/{slug}', [CampController::class, 'show'])->name('show');
    Route::get('/{slug}/register', [CampController::class, 'registerForm'])->name('register');
    Route::post('/{slug}/register', [CampController::class, 'registerStore'])->middleware('throttle:10,1')->name('register.store');
});

// SEO & AI-Agent Readiness Endpoints
Route::get('/sitemap.xml', [SeoAndAiController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoAndAiController::class, 'robots'])->name('seo.robots');
Route::get('/llms.txt', [SeoAndAiController::class, 'llmsTxt'])->name('ai.llms');
Route::get('/llms-full.txt', [SeoAndAiController::class, 'llmsFullTxt'])->name('ai.llms-full');
Route::get('/.well-known/mcp/server-card.json', [SeoAndAiController::class, 'mcpServerCard'])->name('ai.mcp-server-card');

// UI/UX Redesign Interactive Mockups & Design System Showcase (Live DB-Connected Preview)
Route::prefix('design-preview')->name('design-preview.')->group(function () {
    Route::get('/', fn () => redirect()->route('design-preview.homepage'))->name('index');
    Route::get('/system', [DesignPreviewController::class, 'system'])->name('system');
    Route::get('/homepage', [DesignPreviewController::class, 'homepage'])->name('homepage');
    Route::get('/admin', [DesignPreviewController::class, 'admin'])->name('admin');
});

/*
|--------------------------------------------------------------------------
| Authentication (Rate-Limited, Audited)
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,auth_login');
Route::get('/login/two-factor', [AuthController::class, 'showTwoFactorChallenge'])->name('login.two-factor');
Route::post('/login/two-factor', [AuthController::class, 'verifyTwoFactorChallenge'])->middleware('throttle:5,1,auth_2fa')->name('login.two-factor.verify');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1,pwd_forgot')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1,pwd_reset')->name('password.update');

/*
|--------------------------------------------------------------------------
| QR Check-In Mobile Scanner Workspace (Role & Camp Scoped + Offline Sync)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active_staff', 'permission:qr.scan'])->prefix('scanner')->name('scanner.')->group(function () {
    Route::get('/', [ScannerController::class, 'index'])->name('index');
    Route::post('/inspect', [ScannerController::class, 'inspect'])->middleware('throttle:120,1')->name('inspect');
    Route::post('/verify', [ScannerController::class, 'verify'])->middleware('throttle:120,1')->name('verify');
    Route::post('/confirm/{registration}', [ScannerController::class, 'confirmCheckIn'])->middleware('throttle:120,1')->name('confirm');
    Route::get('/search', [ScannerController::class, 'manualSearch'])->middleware('throttle:60,1')->name('search');
    Route::post('/sync-offline', [ScannerController::class, 'syncOffline'])->middleware('throttle:30,1')->name('sync-offline');
    Route::post('/walk-in', [ScannerController::class, 'walkIn'])->middleware('permission:camps.register_walkin')->name('walkin');
});

/*
|--------------------------------------------------------------------------
| Role-Scoped Administrative, Clinical, CRM, Camp, Marketing & Reporting Desk
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active_staff', 'permission:dashboard.view'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Staff Self-Service Account Security & Optional TOTP 2FA
    Route::get('/account/security', [AccountSecurityController::class, 'index'])->name('account.security');
    Route::post('/account/password', [AccountSecurityController::class, 'updatePassword'])->name('account.password');
    Route::post('/account/2fa/enable', [AccountSecurityController::class, 'initiateTwoFactor'])->name('account.2fa.enable');
    Route::post('/account/2fa/confirm', [AccountSecurityController::class, 'confirmTwoFactor'])->name('account.2fa.confirm');
    Route::post('/account/2fa/disable', [AccountSecurityController::class, 'disableTwoFactor'])->name('account.2fa.disable');

    // Local Appointments
    Route::middleware('permission:appointments.view')->group(function () {
        Route::get('/appointments', [AppointmentAdminController::class, 'index'])->name('appointments.index');
    });
    Route::post('/appointments/walk-in', [AppointmentAdminController::class, 'storeWalkIn'])
        ->middleware('permission:appointments.create')->name('appointments.walkin');
    Route::post('/appointments/{appointment}/status', [AppointmentAdminController::class, 'updateStatus'])
        ->middleware('permission:appointments.update_status')->name('appointments.status');
    Route::get('/appointments/export', [AppointmentAdminController::class, 'exportCsv'])
        ->middleware('permission:appointments.export_pii')->name('appointments.export');

    // Schedule Lockouts
    Route::middleware('permission:appointments.blocked_slots.manage')->group(function () {
        Route::get('/blocked-slots', [BlockedSlotAdminController::class, 'index'])->name('blocked-slots.index');
        Route::post('/blocked-slots', [BlockedSlotAdminController::class, 'store'])->name('blocked-slots.store');
        Route::delete('/blocked-slots/{blockedSlot}', [BlockedSlotAdminController::class, 'destroy'])->name('blocked-slots.destroy');
    });

    // Canonical Patients & Private Clinical Vault (STRICTLY DENIED to Marketing & Website Admin)
    Route::middleware('permission:patients.identity.view')->group(function () {
        Route::get('/patients', [PatientAdminController::class, 'index'])->name('patients.index');
        Route::get('/patients/{patient}', [PatientAdminController::class, 'show'])->name('patients.show');
    });
    Route::middleware('permission:patients.clinical_phi.view_edit')->group(function () {
        Route::post('/patients/{patient}/clinical-notes', [PatientAdminController::class, 'updateClinicalNotes'])->name('patients.clinical-notes');
        Route::post('/patients/{patient}/documents', [PatientAdminController::class, 'uploadDocument'])->name('patients.documents.upload');
        Route::get('/patients/{patient}/export', [PatientAdminController::class, 'exportRecord'])->name('patients.export');
        Route::get('/documents/{document}/download', [PatientAdminController::class, 'downloadDocument'])->name('documents.download');
        Route::get('/documents/{document}/signed-download', [PatientAdminController::class, 'signedDownloadDocument'])
            ->middleware('signed')->name('documents.signed-download');
    });
    Route::post('/patients/{patient}/anonymize', [PatientAdminController::class, 'anonymize'])
        ->middleware('role:Super Administrator|Super Admin')->name('patients.anonymize');
    Route::post('/patients/merge', [PatientAdminController::class, 'merge'])
        ->middleware('permission:patients.merge_duplicates')->name('patients.merge');

    // Patient Enquiry CRM (Unified Enquiry Management)
    Route::middleware('permission:crm.enquiries.view_followup')->group(function () {
        Route::get('/enquiries', [EnquiryAdminController::class, 'index'])->name('enquiries.index');
        Route::get('/enquiries/{inquiry}', [EnquiryAdminController::class, 'show'])->name('enquiries.show');
        Route::post('/enquiries/{inquiry}/followups', [EnquiryAdminController::class, 'addFollowup'])->name('enquiries.followups');
        Route::post('/enquiries/{inquiry}/status', [EnquiryAdminController::class, 'updateStatus'])->name('enquiries.status');
    });
    Route::post('/enquiries/{inquiry}/assign', [EnquiryAdminController::class, 'assign'])
        ->middleware('permission:crm.enquiries.assign')->name('enquiries.assign');

    // MAXCARE INTERNATIONAL Cases, Statuses, Clinician Review, Appointments, Quotations, Travel CMS & Export
    Route::middleware('permission:international.cases.view_manage')->group(function () {
        Route::get('/international', [InternationalAdminController::class, 'index'])->name('international.index');
        Route::get('/international/export', [InternationalAdminController::class, 'exportCsv'])
            ->middleware('permission:appointments.export_pii|reports.export_anonymized')->name('international.export');
        Route::get('/international/travel', [InternationalAdminController::class, 'travelIndex'])->name('international.travel.index');
        Route::post('/international/travel', [InternationalAdminController::class, 'travelStore'])->name('international.travel.store');
        Route::post('/international/travel/{resource}/verify-partner', [InternationalAdminController::class, 'verifyPartner'])
            ->middleware('permission:content.verify_clinical|settings.system.manage')->name('international.travel.verify');
        Route::delete('/international/travel/{resource}', [InternationalAdminController::class, 'travelDestroy'])->name('international.travel.destroy');
        Route::get('/international/{internationalCase}', [InternationalAdminController::class, 'show'])->name('international.show');
        Route::patch('/international/{internationalCase}', [InternationalAdminController::class, 'updateCase'])->name('international.update');
        Route::post('/international/{internationalCase}/notes', [InternationalAdminController::class, 'storeNote'])->name('international.notes.store');
        Route::post('/international/{internationalCase}/clinician-review', [InternationalAdminController::class, 'submitClinicianReview'])->name('international.clinician-review');
        Route::post('/international/{internationalCase}/appointments', [InternationalAdminController::class, 'scheduleAppointment'])->name('international.appointments.store');
        Route::delete('/international/documents/{document}/purge', [InternationalAdminController::class, 'purgeDocument'])->name('international.documents.purge');
    });
    Route::get('/quotations', [InternationalAdminController::class, 'quotationsIndex'])
        ->middleware('permission:international.cases.view_manage|quotations.draft_send|quotations.verify_clinical|quotations.approve_commercial')
        ->name('quotations.index');
    Route::post('/international/{internationalCase}/quotations', [InternationalAdminController::class, 'storeQuotation'])
        ->middleware('permission:quotations.draft_send')->name('quotations.store');
    Route::get('/quotations/{quotation}/pdf', [InternationalAdminController::class, 'downloadQuotationPdf'])
        ->middleware('permission:international.cases.view_manage')->name('quotations.pdf');
    Route::post('/quotations/{quotation}/verify-clinical', [InternationalAdminController::class, 'verifyQuotation'])
        ->middleware('permission:quotations.verify_clinical')->name('quotations.verify');
    Route::post('/quotations/{quotation}/approve-send', [InternationalAdminController::class, 'approveAndSendQuotation'])
        ->middleware('permission:quotations.approve_commercial')->name('quotations.approve');

    // Medical & Dental Camps (Creation, QR Poster PDF, Visitor Filters, Outcomes, Analytics, CSV/Excel Export)
    Route::middleware('permission:camps.manage|camps.registrations.view')->group(function () {
        Route::get('/camps', [CampAdminController::class, 'index'])->name('camps.index');
        Route::get('/camps/visitors', [CampAdminController::class, 'visitors'])->name('camps.visitors');
        Route::get('/camps/analytics', [CampAdminController::class, 'analytics'])->name('camps.analytics');
        Route::get('/camps/export', [CampAdminController::class, 'export'])
            ->middleware('permission:appointments.export_pii|reports.export_anonymized|camps.manage')->name('camps.export');
        Route::get('/camps/{camp}', [CampAdminController::class, 'show'])->name('camps.show');
        Route::get('/camps/{camp}/poster.pdf', [CampAdminController::class, 'downloadPosterPdf'])->name('camps.poster');
    });
    Route::middleware('permission:camps.manage')->group(function () {
        Route::post('/camps', [CampAdminController::class, 'store'])->name('camps.store');
        Route::put('/camps/{camp}', [CampAdminController::class, 'update'])->name('camps.update');
        Route::post('/camps/{camp}/status', [CampAdminController::class, 'updateStatus'])->name('camps.status');
        Route::post('/camps/{camp}/staff', [CampAdminController::class, 'assignStaff'])->name('camps.staff');
        Route::post('/camps/registrations/{registration}/cancel', [CampAdminController::class, 'cancelRegistration'])->name('camps.registrations.cancel');
    });
    Route::post('/camps/registrations/{registration}/screening', [CampAdminController::class, 'storeScreening'])
        ->middleware('permission:camps.screenings.manage')->name('camps.screening');
    Route::post('/camps/registrations/{registration}/refer', [CampAdminController::class, 'referToClinic'])
        ->middleware('permission:camps.refer_to_clinic')->name('camps.refer');

    // Brand Settings & Clinic Hours
    Route::middleware('permission:settings.branding_hours.manage|settings.system.manage')->group(function () {
        Route::get('/settings', [ClinicSettingAdminController::class, 'index'])->name('settings.index');
        Route::post('/settings', [ClinicSettingAdminController::class, 'update'])->name('settings.update');
        Route::post('/settings/hours', [ClinicSettingAdminController::class, 'updateHours'])->name('settings.hours');
    });

    // Treatments & Services CMS
    Route::middleware('permission:catalog.services.draft|catalog.services.publish|content.verify_clinical')->group(function () {
        Route::get('/services', [ServiceAdminController::class, 'index'])->name('services.index');
        Route::post('/services', [ServiceAdminController::class, 'store'])->name('services.store');
        Route::put('/services/{service}', [ServiceAdminController::class, 'update'])->name('services.update');
        Route::post('/services/{service}/toggle-status', [ServiceAdminController::class, 'toggleStatus'])->name('services.toggle-status');
        Route::delete('/services/{service}', [ServiceAdminController::class, 'destroy'])->name('services.destroy');
    });
    Route::post('/services/{service}/verify', [ServiceAdminController::class, 'verify'])
        ->middleware('permission:content.verify_clinical')->name('services.verify');

    // Doctors & Specialists CMS
    Route::middleware('permission:doctors.profiles.manage|content.verify_clinical')->group(function () {
        Route::get('/doctors', [DoctorAdminController::class, 'index'])->name('doctors.index');
        Route::post('/doctors', [DoctorAdminController::class, 'store'])->name('doctors.store');
        Route::put('/doctors/{specialist}', [DoctorAdminController::class, 'update'])->name('doctors.update');
        Route::post('/doctors/{specialist}/toggle-status', [DoctorAdminController::class, 'toggleStatus'])->name('doctors.toggle-status');
        Route::delete('/doctors/{specialist}', [DoctorAdminController::class, 'destroy'])->name('doctors.destroy');
    });
    Route::post('/doctors/{specialist}/verify', [DoctorAdminController::class, 'verify'])
        ->middleware('permission:content.verify_clinical')->name('doctors.verify');

    // Before/After Gallery (Consent + Clinical Verification Gate + Consent Withdrawal + Secure Originals)
    Route::middleware('permission:gallery.draft|gallery.publish|content.verify_clinical')->group(function () {
        Route::get('/gallery', [GalleryAdminController::class, 'index'])->name('gallery.index');
        Route::post('/gallery', [GalleryAdminController::class, 'store'])->name('gallery.store');
        Route::put('/gallery/{beforeAfterCase}', [GalleryAdminController::class, 'update'])->name('gallery.update');
        Route::post('/gallery/{beforeAfterCase}/toggle-status', [GalleryAdminController::class, 'toggleStatus'])->name('gallery.toggle-status');
        Route::post('/gallery/{beforeAfterCase}/withdraw-consent', [GalleryAdminController::class, 'withdrawConsent'])->name('gallery.withdraw-consent');
        Route::get('/gallery/{beforeAfterCase}/original/{side}', [GalleryAdminController::class, 'downloadOriginal'])->name('gallery.original');
        Route::delete('/gallery/{beforeAfterCase}', [GalleryAdminController::class, 'destroy'])->name('gallery.destroy');
    });
    Route::post('/gallery/{beforeAfterCase}/verify', [GalleryAdminController::class, 'verifyAndPublish'])
        ->middleware('permission:content.verify_clinical')->name('gallery.verify');

    // Dedicated Specialties & Testimonials Management Routes
    Route::get('/specialties', [CmsAdminController::class, 'specialties'])
        ->middleware('permission:catalog.categories.manage|cms.pages.draft|seo.manage')
        ->name('specialties.index');
    Route::get('/testimonials', [CmsAdminController::class, 'testimonials'])
        ->middleware('permission:testimonials.moderate|cms.pages.draft')
        ->name('testimonials.index');

    // CMS Pages, Categories, Testimonials & FAQs
    Route::middleware('permission:cms.pages.draft|cms.pages.publish|catalog.categories.manage|testimonials.moderate|seo.manage')->group(function () {
        Route::get('/cms', [CmsAdminController::class, 'index'])->name('cms.index');
        Route::post('/cms/pages/{cmsPage}', [CmsAdminController::class, 'updatePage'])->name('cms.pages.update');
        Route::post('/cms/categories', [CmsAdminController::class, 'storeCategory'])->name('cms.categories.store');
        Route::post('/cms/categories/{category}/update', [CmsAdminController::class, 'updateCategory'])->name('cms.categories.update');
        Route::post('/cms/testimonials', [CmsAdminController::class, 'storeTestimonial'])->name('cms.testimonials.store');
        Route::post('/cms/testimonials/{testimonial}/toggle', [CmsAdminController::class, 'toggleTestimonial'])->name('cms.testimonials.toggle');
        Route::post('/cms/faqs', [CmsAdminController::class, 'storeFaq'])->name('cms.faqs.store');
        Route::post('/cms/redirects', [CmsAdminController::class, 'storeRedirect'])->name('cms.redirects.store');
        Route::delete('/cms/redirects/{redirect}', [CmsAdminController::class, 'destroyRedirect'])->name('cms.redirects.destroy');
    });

    // Notifications Management
    Route::middleware('permission:notifications.templates.manage|notifications.logs.view')->group(function () {
        Route::get('/notifications', [NotificationAdminController::class, 'index'])->name('notifications.index');
    });
    Route::post('/notifications/channels', [NotificationAdminController::class, 'updateChannels'])
        ->middleware('permission:notifications.templates.manage')->name('notifications.channels.update');
    Route::post('/notifications/templates/{template}', [NotificationAdminController::class, 'updateTemplate'])
        ->middleware('permission:notifications.templates.manage')->name('notifications.templates.update');

    // Reporting & Analytics (Non-PHI Marketing + Operational Aggregates)
    Route::middleware('permission:reports.operational_aggregated|reports.marketing_utm_funnels')->group(function () {
        Route::get('/reports', [ReportAdminController::class, 'index'])->name('reports.index');
    });
    Route::get('/reports/export-anonymized', [ReportAdminController::class, 'exportAnonymized'])
        ->middleware('permission:reports.export_anonymized')->name('reports.export');

    // Security, Users/Roles, Permission Matrix & Immutable Audit Logs
    Route::middleware('permission:users.roles.manage')->group(function () {
        Route::get('/users', [SecurityAdminController::class, 'users'])->name('users.index');
        Route::post('/users', [SecurityAdminController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/role', [SecurityAdminController::class, 'updateUserRole'])->name('users.role');
        Route::post('/users/{user}/unlock', [SecurityAdminController::class, 'unlockUser'])->name('users.unlock');
        Route::get('/roles', [SecurityAdminController::class, 'roles'])->name('roles.index');
        Route::post('/roles/{role}/permissions', [SecurityAdminController::class, 'updateRolePermissions'])->name('roles.permissions');
    });
    Route::get('/audit-logs', [SecurityAdminController::class, 'auditLogs'])
        ->middleware('permission:audit_logs.view')->name('audit-logs.index');
});
