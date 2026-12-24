<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->text('address');
            $table->string('city', 80)->default('Rawalpindi');
            $table->char('country_code', 2)->default('PK');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('google_maps_embed_url', 600)->nullable();
            $table->string('primary_phone_e164', 25)->nullable();
            $table->string('whatsapp_phone_e164', 25)->nullable();
            $table->string('landline', 30)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('timezone', 64)->default('Asia/Karachi');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('mrn', 32)->unique();
            $table->string('full_name', 150);
            $table->string('phone_e164', 25)->nullable()->unique();
            $table->string('whatsapp_e164', 25)->nullable();
            $table->string('email', 191)->nullable()->index();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->char('country_code', 2)->default('PK');
            $table->string('city', 100)->nullable();
            $table->string('preferred_language', 10)->default('en');
            $table->string('patient_type', 20)->default('local'); // local, international, camp
            $table->longText('medical_history_enc')->nullable();
            $table->text('allergies_enc')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('anonymized_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['country_code', 'patient_type']);
        });

        Schema::create('patient_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('consent_type', 50); // privacy_policy, appointment_booking, photo_publication, camp_screening, international_data_transfer
            $table->string('policy_version', 20)->default('2026.1');
            $table->string('context_type', 100)->nullable();
            $table->unsignedBigInteger('context_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('accepted_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'consent_type']);
            $table->index(['context_type', 'context_id']);
        });

        Schema::create('patient_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('attachable_type', 100)->nullable();
            $table->unsignedBigInteger('attachable_id')->nullable();
            $table->string('category', 40)->default('clinical_photo'); // opg_xray, cbct, clinical_photo, prescription, treatment_plan, quotation_pdf, consent_form, lab_report
            $table->string('disk', 30)->default('local');
            $table->string('storage_path', 500);
            $table->text('original_filename_enc')->nullable();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->char('sha256_checksum', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('visible_to_patient')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['patient_id', 'category']);
            $table->index(['attachable_type', 'attachable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_documents');
        Schema::dropIfExists('patient_consents');
        Schema::dropIfExists('patients');
        Schema::dropIfExists('branches');
    }
};
