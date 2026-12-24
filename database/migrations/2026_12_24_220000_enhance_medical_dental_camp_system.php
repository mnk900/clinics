<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('camps', function (Blueprint $table) {
            if (! Schema::hasColumn('camps', 'google_maps_url')) {
                $table->string('google_maps_url', 500)->nullable();
            }
            if (! Schema::hasColumn('camps', 'registration_starts_at')) {
                $table->timestamp('registration_starts_at')->nullable();
            }
            if (! Schema::hasColumn('camps', 'registration_ends_at')) {
                $table->timestamp('registration_ends_at')->nullable();
            }
            if (! Schema::hasColumn('camps', 'participating_specialty_ids')) {
                $table->json('participating_specialty_ids')->nullable();
            }
            if (! Schema::hasColumn('camps', 'participating_doctor_ids')) {
                $table->json('participating_doctor_ids')->nullable();
            }
            if (! Schema::hasColumn('camps', 'visitor_instructions')) {
                $table->text('visitor_instructions')->nullable();
            }
            if (! Schema::hasColumn('camps', 'contact_details')) {
                $table->string('contact_details', 255)->nullable();
            }
            if (! Schema::hasColumn('camps', 'banner_image_path')) {
                $table->string('banner_image_path', 255)->nullable();
            }
            if (! Schema::hasColumn('camps', 'campaign_tracking_code')) {
                $table->string('campaign_tracking_code', 64)->nullable();
            }
            if (! Schema::hasColumn('camps', 'slots_enabled')) {
                $table->boolean('slots_enabled')->default(false);
            }
            if (! Schema::hasColumn('camps', 'retention_days')) {
                $table->unsignedInteger('retention_days')->default(2555);
            }
        });

        Schema::table('camp_registrations', function (Blueprint $table) {
            if (! Schema::hasColumn('camp_registrations', 'service_category_id')) {
                $table->unsignedBigInteger('service_category_id')->nullable()->index();
            }
            if (! Schema::hasColumn('camp_registrations', 'service_id')) {
                $table->unsignedBigInteger('service_id')->nullable()->index();
            }
            if (! Schema::hasColumn('camp_registrations', 'preferred_time_slot')) {
                $table->string('preferred_time_slot', 30)->nullable();
            }
            if (! Schema::hasColumn('camp_registrations', 'visitor_age')) {
                $table->unsignedSmallInteger('visitor_age')->nullable();
            }
            if (! Schema::hasColumn('camp_registrations', 'visitor_dob')) {
                $table->date('visitor_dob')->nullable();
            }
            if (! Schema::hasColumn('camp_registrations', 'is_minor')) {
                $table->boolean('is_minor')->default(false);
            }
            if (! Schema::hasColumn('camp_registrations', 'guardian_name')) {
                $table->string('guardian_name', 150)->nullable();
            }
            if (! Schema::hasColumn('camp_registrations', 'guardian_relation')) {
                $table->string('guardian_relation', 60)->nullable();
            }
            if (! Schema::hasColumn('camp_registrations', 'guardian_phone')) {
                $table->string('guardian_phone', 30)->nullable();
            }
            if (! Schema::hasColumn('camp_registrations', 'guardian_consent_accepted')) {
                $table->boolean('guardian_consent_accepted')->default(false);
            }
            if (! Schema::hasColumn('camp_registrations', 'additional_info_enc')) {
                $table->text('additional_info_enc')->nullable();
            }
            if (! Schema::hasColumn('camp_registrations', 'marketing_consent')) {
                $table->boolean('marketing_consent')->default(false);
            }
            if (! Schema::hasColumn('camp_registrations', 'campaign_code')) {
                $table->string('campaign_code', 64)->nullable();
            }
            if (! Schema::hasColumn('camp_registrations', 'follow_up_status')) {
                $table->string('follow_up_status', 40)->default('none')->index();
            }
            if (! Schema::hasColumn('camp_registrations', 'idempotency_key')) {
                $table->string('idempotency_key', 80)->nullable()->index();
            }
        });

        Schema::table('camp_screenings', function (Blueprint $table) {
            if (! Schema::hasColumn('camp_screenings', 'specialist_id')) {
                $table->unsignedBigInteger('specialist_id')->nullable()->index();
            }
            if (! Schema::hasColumn('camp_screenings', 'outcome_status')) {
                $table->string('outcome_status', 40)->default('consultation_completed');
            }
            if (! Schema::hasColumn('camp_screenings', 'follow_up_notes_enc')) {
                $table->text('follow_up_notes_enc')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Additive non-destructive migration
    }
};
