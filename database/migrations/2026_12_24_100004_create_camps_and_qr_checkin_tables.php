<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('camps', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('slug', 140)->unique();
            $table->string('title', 191);
            $table->string('camp_type', 30)->default('dental'); // dental, medical, aesthetic, combined
            $table->string('partner_organization', 191)->nullable();
            $table->text('description')->nullable();
            $table->string('venue_name', 191);
            $table->text('venue_address');
            $table->string('city', 80)->default('Rawalpindi');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->default('09:00:00');
            $table->time('end_time')->default('17:00:00');
            $table->unsignedInteger('max_capacity')->nullable();
            $table->char('public_qr_token', 36)->unique();
            $table->string('status', 30)->default('draft'); // draft, published, registration_open, active, completed, archived
            $table->foreignId('camp_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'start_date']);
        });

        Schema::create('camp_staff_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_id')->constrained('camps')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('assignment_role', 30)->default('registration_staff'); // manager, registration_staff, clinician, triage
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();

            $table->unique(['camp_id', 'user_id'], 'camp_staff_unique');
        });

        Schema::create('camp_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_no', 32)->unique();
            $table->foreignId('camp_id')->constrained('camps')->restrictOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('patient_consent_id')->nullable()->constrained('patient_consents')->nullOnDelete();
            $table->string('registration_source', 30)->default('qr_self'); // qr_self, web_pre_reg, walk_in_staff
            $table->string('status', 30)->default('registered'); // registered, checked_in, triaged, screened, referred, no_show, cancelled
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('queue_number')->nullable();
            $table->foreignId('referral_enquiry_id')->nullable()->constrained('inquiries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['camp_id', 'patient_id'], 'camp_reg_unique_visitor');
            $table->index(['camp_id', 'status']);
        });

        Schema::create('camp_screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camp_registration_id')->unique()->constrained('camp_registrations')->cascadeOnDelete();
            $table->foreignId('clinician_id')->constrained('users')->restrictOnDelete();
            $table->text('screening_notes_enc');
            $table->string('urgency_level', 20)->default('routine'); // routine, priority, urgent
            $table->foreignId('recommended_service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->boolean('clinic_referral_recommended')->default(false);
            $table->timestamp('screened_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('qr_tokens', function (Blueprint $table) {
            $table->id();
            $table->char('token_id', 36)->unique();
            $table->char('token_hash', 64)->unique();
            $table->string('subject_type', 40); // camp_registration, appointment, camp_kiosk
            $table->unsignedBigInteger('subject_id');
            $table->string('status', 20)->default('active'); // active, used, revoked, expired
            $table->timestamp('expires_at');
            $table->unsignedInteger('scan_count')->default(0);
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('qr_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qr_token_id')->constrained('qr_tokens')->restrictOnDelete();
            $table->foreignId('scanned_by')->constrained('users')->restrictOnDelete();
            $table->string('scan_result', 30); // success, duplicate, expired, revoked, unauthorized_camp
            $table->string('device_fingerprint', 128)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('scanned_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_checkins');
        Schema::dropIfExists('qr_tokens');
        Schema::dropIfExists('camp_screenings');
        Schema::dropIfExists('camp_registrations');
        Schema::dropIfExists('camp_staff_assignments');
        Schema::dropIfExists('camps');
    }
};
