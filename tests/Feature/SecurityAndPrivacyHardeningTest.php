<?php

namespace Tests\Feature;

use App\Domain\Governance\AccessControlGuard;
use App\Domain\Governance\AuditLogger;
use App\Domain\Governance\DataClassification;
use App\Domain\Governance\PatientPrivacyService;
use App\Domain\Governance\PrivateVaultService;
use App\Domain\Security\EncryptedBackupService;
use App\Domain\Security\TotpService;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\PatientConsent;
use App\Models\PatientDocument;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Specialist;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use LogicException;
use Tests\TestCase;

class SecurityAndPrivacyHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function makeUser(string $role, string $email, string $password = 'StrongClinical!2026#'): User
    {
        $u = User::create([
            'name' => $role,
            'email' => $email,
            'password' => Hash::make($password),
            'is_active' => true,
        ]);
        $u->assignRole($role);

        return $u;
    }

    public function test_seven_tier_data_classification_and_ai_restriction_headers_and_privacy_policy(): void
    {
        $registry = DataClassification::registry();
        $this->assertCount(7, $registry);
        foreach ([
            DataClassification::TIER_PUBLIC,
            DataClassification::TIER_PII,
            DataClassification::TIER_CONTACT,
            DataClassification::TIER_MEDICAL,
            DataClassification::TIER_MEDICAL_DOCUMENTS,
            DataClassification::TIER_ADMINISTRATIVE,
            DataClassification::TIER_AUTHENTICATION,
        ] as $tier) {
            $this->assertArrayHasKey($tier, $registry);
            $this->assertFalse($registry[$tier]['ai_training_allowed']);
        }

        // AI Policy forbids AI training, advertising, or unconsented portfolios
        $this->assertFalse(DataClassification::AI_POLICY['allow_patient_data_for_ai_training']);
        $this->assertFalse(DataClassification::AI_POLICY['allow_medical_images_for_ai_training']);
        $this->assertFalse(DataClassification::AI_POLICY['allow_patient_data_for_advertising']);
        $this->assertFalse(DataClassification::AI_POLICY['allow_portfolio_without_written_consent']);

        // Privacy policy publicly commits to AI restriction
        $this->get('/privacy-policy')
            ->assertStatus(200)
            ->assertSee('AI Restriction')
            ->assertSee('artificial intelligence (AI) model training');

        // Private/auth routes carry X-Robots-Tag: noai, noimageai + no-store + CSP
        $loginRes = $this->get('/login')->assertStatus(200);
        $this->assertStringContainsString('noai', (string) $loginRes->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('noimageai', (string) $loginRes->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $loginRes->headers->get('Cache-Control'));
        $this->assertNotEmpty($loginRes->headers->get('Content-Security-Policy'));
    }

    public function test_authentication_lockout_strong_password_reset_and_optional_totp_2fa(): void
    {
        $password = 'StrongClinical!2026#';
        $user = $this->makeUser('Receptionist', 'lockout@maxcare.test', $password);

        // Strong password hashing verified (not plaintext)
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));

        // Mass-assignment protection on sensitive security columns
        $user->fill([
            'failed_login_attempts' => 99,
            'locked_until' => now()->addDays(5),
            'two_factor_secret' => 'INJECTEDSECRET',
        ]);
        $this->assertSame(0, (int) $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
        $this->assertNull($user->two_factor_secret);

        // 5 failed logins trigger 15-minute account lockout
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'email' => 'lockout@maxcare.test',
                'password' => 'WrongPassword123!',
            ])->assertSessionHasErrors('email');
        }

        $user->refresh();
        $this->assertTrue($user->isLockedOut());
        $this->assertTrue(AuditLog::where('action', 'account_locked')->where('subject_id', $user->id)->exists());

        // Even with the CORRECT password, locked account cannot sign in
        $this->post('/login', [
            'email' => 'lockout@maxcare.test',
            'password' => $password,
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Super Admin unlocks account
        $admin = $this->makeUser('Super Administrator', 'super@maxcare.test');
        $this->actingAs($admin)->post("/admin/users/{$user->id}/unlock")->assertRedirect();
        $user->refresh();
        $this->assertFalse($user->isLockedOut());
        auth()->logout();

        // Secure Password Reset flow (non-enumerating + SHA-256 hashed token + strong password enforcement)
        $this->post('/forgot-password', ['email' => 'nonexistent@maxcare.test'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $plainToken = bin2hex(random_bytes(32));
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => 'lockout@maxcare.test'],
            ['token' => hash('sha256', $plainToken), 'created_at' => now()]
        );

        // Weak password rejected
        $this->post('/reset-password', [
            'token' => $plainToken,
            'email' => 'lockout@maxcare.test',
            'password' => 'weakpass',
            'password_confirmation' => 'weakpass',
        ])->assertSessionHasErrors('password');

        // Strong password succeeds
        $newPassword = 'RotatedStrong!2026#';
        $this->post('/reset-password', [
            'token' => $plainToken,
            'email' => 'lockout@maxcare.test',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect('/login');
        $this->assertNull(DB::table('password_reset_tokens')->where('email', 'lockout@maxcare.test')->first());

        // Optional TOTP 2FA enrollment + login challenge + recovery code
        $totp = app(TotpService::class);
        $this->actingAs($user)->post('/admin/account/2fa/enable')->assertRedirect();
        $pendingSecret = session('pending_2fa_secret');
        $this->assertNotEmpty($pendingSecret);

        $validCode = $totp->currentCode($pendingSecret);
        $confirmRes = $this->actingAs($user)->post('/admin/account/2fa/confirm', ['code' => $validCode]);
        $confirmRes->assertRedirect();
        $recoveryCodes = session('two_factor_recovery_codes_once');
        $this->assertCount(8, $recoveryCodes);

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        auth()->logout();
        session()->flush();

        // Login now redirects to /login/two-factor instead of granting immediate access
        $this->post('/login', [
            'email' => 'lockout@maxcare.test',
            'password' => $newPassword,
        ])->assertRedirect('/login/two-factor');
        $this->assertGuest();

        // Invalid TOTP rejected
        $this->post('/login/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        // Single-use recovery code succeeds and logs user in
        $this->post('/login/two-factor', ['code' => $recoveryCodes[0]])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_document_security_signed_expiring_urls_service_rbac_idor_and_privacy_workflows(): void
    {
        Storage::fake('local');

        $admin = $this->makeUser('Super Administrator', 'vaultadmin@maxcare.test');
        $docUserA = $this->makeUser('Doctor/Clinician', 'dra@maxcare.test');
        $docUserB = $this->makeUser('Doctor/Clinician', 'drb@maxcare.test');
        $marketing = $this->makeUser('Marketing Manager', 'mktsec@maxcare.test');

        $specA = Specialist::create([
            'user_id' => $docUserA->id,
            'name' => 'Dr. A',
            'slug' => 'dr-a-sec',
            'title' => 'Dental Surgeon',
            'qualification_summary' => 'BDS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);
        Specialist::create([
            'user_id' => $docUserB->id,
            'name' => 'Dr. B',
            'slug' => 'dr-b-sec',
            'title' => 'Dermatologist',
            'qualification_summary' => 'MBBS',
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $cat = ServiceCategory::create(['title' => 'Dental', 'slug' => 'dental-sec', 'is_active' => true]);
        $srv = Service::create([
            'category_id' => $cat->id,
            'title' => 'Root Canal',
            'slug' => 'root-canal-sec',
            'short_description' => 'Endodontic therapy.',
            'full_details' => 'Clinical details.',
            'price_type' => 'consultation_required',
            'is_active' => true,
            'publish_status' => 'published',
        ]);

        $patient = Patient::create([
            'mrn' => 'MC-2026-SEC-01',
            'full_name' => 'Nadia Tariq',
            'phone_e164' => '+923001234567',
            'email' => 'nadia@example.test',
            'medical_history_enc' => 'Penicillin allergy noted.',
        ]);
        Appointment::create([
            'reference_no' => 'APT-SEC-01',
            'patient_id' => $patient->id,
            'service_id' => $srv->id,
            'specialist_id' => $specA->id,
            'patient_name' => $patient->full_name,
            'patient_phone' => $patient->phone_e164,
            'patient_email' => $patient->email,
            'appointment_date' => now()->toDateString(),
            'appointment_time_slot' => '11:00 AM',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);
        PatientConsent::create([
            'patient_id' => $patient->id,
            'consent_type' => 'privacy_policy',
            'policy_version' => 'v1.0',
            'accepted_at' => now(),
        ]);

        // Upload real PDF to encrypted private vault (never inside public/)
        $pdfBytes = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF";
        $tmpPdf = tempnam(sys_get_temp_dir(), 'mc_pdf_');
        file_put_contents($tmpPdf, $pdfBytes);
        $uploadedPdf = new UploadedFile($tmpPdf, 'opg_report.pdf', 'application/pdf', null, true);

        $vault = app(PrivateVaultService::class);
        $doc = $vault->store($uploadedPdf, $patient, 'opg_xray', Patient::class, $patient->id, $admin->id);

        $this->assertTrue($doc->is_encrypted);
        $this->assertStringStartsWith('vault/patients/', $doc->storage_path);
        $this->assertFalse(file_exists(public_path($doc->storage_path)));
        // Raw stored bytes on disk are encrypted (not plaintext %PDF-1.4)
        $this->assertStringNotContainsString('%PDF-1.4', (string) Storage::disk('local')->get($doc->storage_path));

        // Expiring signed download URL works for assigned Doctor A
        $signedUrl = $vault->temporarySignedDownloadUrl($doc, 10);
        $dlRes = $this->actingAs($docUserA)->get($signedUrl);
        $dlRes->assertStatus(200);
        $this->assertStringContainsString('noai', (string) $dlRes->headers->get('X-Robots-Tag'));

        // IDOR protection: Unassigned Doctor B is DENIED even with valid signed URL!
        $this->actingAs($docUserB)->get($signedUrl)->assertStatus(403);

        // Backend service-level RBAC check (independent of routes): Marketing Manager throws AuthorizationException
        $this->expectException(AuthorizationException::class);
        try {
            AccessControlGuard::requireDocumentAccess($marketing, $doc);
        } finally {
            // Also verify tampered signature returns 403
            $this->actingAs($admin)->get($signedUrl . 'tampered')->assertStatus(403);

            // Expired signed URL returns 403
            $expiredUrl = URL::temporarySignedRoute('admin.documents.signed-download', now()->subMinute(), ['document' => $doc->id]);
            $this->actingAs($admin)->get($expiredUrl)->assertStatus(403);

            // Authorized Patient Data Export & Access History
            $exportRes = $this->actingAs($admin)->get("/admin/patients/{$patient->id}/export");
            $exportRes->assertStatus(200)->assertJsonPath('identity_and_contact.mrn', 'MC-2026-SEC-01');
            $this->assertStringContainsString('noai', (string) $exportRes->headers->get('X-Robots-Tag'));

            $privacy = app(PatientPrivacyService::class);
            $history = $privacy->accessHistory($patient);
            $this->assertTrue($history->pluck('action')->contains('document_downloaded'));
            $this->assertTrue($history->pluck('action')->contains('patient_data_exported'));

            // Retention policy enforcement purges expired documents
            $doc->update(['retention_until' => now()->subDay()]);
            Artisan::call('maxcare:enforce-retention');
            $this->assertSoftDeleted('patient_documents', ['id' => $doc->id]);

            // Privacy erasure / anonymization workflow (Super Admin only)
            $this->actingAs($docUserA)->post("/admin/patients/{$patient->id}/anonymize", ['reason' => 'Doctor attempt'])->assertStatus(403);
            $this->actingAs($admin)->post("/admin/patients/{$patient->id}/anonymize", ['reason' => 'Verified patient erasure request #402'])->assertRedirect();

            $trashed = Patient::withTrashed()->findOrFail($patient->id);
            $this->assertNotNull($trashed->anonymized_at);
            $this->assertStringContainsString('Anonymized Patient', $trashed->full_name);
            $this->assertNull($trashed->email);
            $this->assertNull($trashed->medical_history_enc);
            @unlink($tmpPdf);
        }
    }

    public function test_immutable_hash_chained_audit_logs_block_mutation_and_detect_tampering(): void
    {
        $log1 = AuditLogger::record('security_test_event_1', null, null, ['password' => 'SuperSecret!123', 'note' => 'ok']);
        $log2 = AuditLogger::record('security_test_event_2', null, null, ['info' => 'chained']);

        // Secret keys automatically redacted
        $this->assertSame('[REDACTED]', $log1->new_values_redacted['password'] ?? null);
        // Hash chain links log2 -> log1
        $this->assertSame($log1->record_hash, $log2->previous_hash);
        $this->assertTrue(AuditLogger::verifyChain()['valid']);

        // Model immutability blocks update & delete
        $updateBlocked = false;
        try {
            $log1->update(['action' => 'tampered_action']);
        } catch (LogicException) {
            $updateBlocked = true;
        }
        $this->assertTrue($updateBlocked, 'AuditLog::update must throw LogicException.');

        $deleteBlocked = false;
        try {
            $log1->delete();
        } catch (LogicException) {
            $deleteBlocked = true;
        }
        $this->assertTrue($deleteBlocked, 'AuditLog::delete must throw LogicException.');

        // Direct SQL tampering is detected by AuditLogger::verifyChain()
        DB::table('audit_logs')->where('id', $log1->id)->update(['action' => 'sql_tampered']);
        $verify = AuditLogger::verifyChain();
        $this->assertFalse($verify['valid']);
        $this->assertSame($log1->id, $verify['broken_id']);
    }

    public function test_encrypted_backup_and_non_destructive_restoration_verification(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('vault/patients/1/sample.pdf.enc', 'encrypted-clinical-blob');

        $backups = app(EncryptedBackupService::class);
        $manifest = $backups->createBackup(30);

        $this->assertTrue($manifest['encrypted']);
        $this->assertGreaterThan(0, $manifest['table_count']);
        $this->assertSame(1, $manifest['document_count']);
        $this->assertTrue(Storage::disk('local')->exists($manifest['bundle_path']));
        // Backup stored strictly outside public/
        $this->assertFalse(file_exists(public_path($manifest['bundle_path'])));

        // Restoration verification succeeds cleanly
        $verification = $backups->verifyRestoration($manifest['backup_id']);
        $this->assertTrue($verification['verified']);
        $this->assertTrue($verification['checksum_valid']);
        $this->assertSame(1, $verification['documents_verified']);
        $this->assertTrue(AuditLog::where('action', 'backup_restoration_verified')->exists());
    }
}
