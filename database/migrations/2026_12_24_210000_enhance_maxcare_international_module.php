<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('international_cases', function (Blueprint $table) {
            if (! Schema::hasColumn('international_cases', 'service_category_id')) {
                $table->foreignId('service_category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            }
            if (! Schema::hasColumn('international_cases', 'patient_age')) {
                $table->unsignedSmallInteger('patient_age')->nullable();
            }
            if (! Schema::hasColumn('international_cases', 'patient_dob')) {
                $table->date('patient_dob')->nullable();
            }
            if (! Schema::hasColumn('international_cases', 'flexible_travel_dates')) {
                $table->boolean('flexible_travel_dates')->default(false);
            }
            if (! Schema::hasColumn('international_cases', 'consultation_preference')) {
                $table->string('consultation_preference', 50)->nullable();
            }
            if (! Schema::hasColumn('international_cases', 'additional_info_enc')) {
                $table->text('additional_info_enc')->nullable();
            }
            if (! Schema::hasColumn('international_cases', 'visitor_timezone')) {
                $table->string('visitor_timezone', 64)->default('UTC');
            }
            if (! Schema::hasColumn('international_cases', 'preferred_locale')) {
                $table->string('preferred_locale', 10)->default('en');
            }
            if (! Schema::hasColumn('international_cases', 'marketing_consent')) {
                $table->boolean('marketing_consent')->default(false);
            }
            if (! Schema::hasColumn('international_cases', 'whatsapp_ack_opt_in')) {
                $table->boolean('whatsapp_ack_opt_in')->default(false);
            }
            if (! Schema::hasColumn('international_cases', 'clinician_review_notes_enc')) {
                $table->text('clinician_review_notes_enc')->nullable();
            }
            if (! Schema::hasColumn('international_cases', 'clinician_reviewed_by')) {
                $table->foreignId('clinician_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('international_cases', 'clinician_reviewed_at')) {
                $table->timestamp('clinician_reviewed_at')->nullable();
            }
            if (! Schema::hasColumn('international_cases', 'records_token_hash')) {
                $table->string('records_token_hash', 64)->nullable()->index();
            }
        });

        // Normalize legacy status values to new 10-status taxonomy where present
        DB::table('international_cases')->where('status', 'intake')->update(['status' => 'new']);
        DB::table('international_cases')->where('status', 'clinical_review')->update(['status' => 'clinical_review_pending']);
        DB::table('international_cases')->where('status', 'quotation_sent')->update(['status' => 'proposal_sent']);
        DB::table('international_cases')->where('status', 'post_op_followup')->update(['status' => 'follow_up_due']);

        if (! Schema::hasTable('international_case_status_histories')) {
            Schema::create('international_case_status_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('international_case_id');
                $table->foreign('international_case_id', 'ic_hist_case_fk')->references('id')->on('international_cases')->cascadeOnDelete();
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->foreign('changed_by', 'ic_hist_user_fk')->references('id')->on('users')->nullOnDelete();
                $table->text('note')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('international_case_notes')) {
            Schema::create('international_case_notes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('international_case_id');
                $table->foreign('international_case_id', 'ic_notes_case_fk')->references('id')->on('international_cases')->cascadeOnDelete();
                $table->unsignedBigInteger('author_id')->nullable();
                $table->foreign('author_id', 'ic_notes_author_fk')->references('id')->on('users')->nullOnDelete();
                $table->string('note_type', 30)->default('internal'); // internal, clinician_review
                $table->text('body_enc');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('international_travel_resources')) {
            Schema::create('international_travel_resources', function (Blueprint $table) {
                $table->id();
                $table->string('resource_type', 30)->default('hotel'); // hotel, transport, visa_guidance
                $table->string('name', 191);
                $table->string('category_label', 80)->nullable();
                $table->string('distance_from_clinic', 120)->nullable();
                $table->text('description')->nullable();
                $table->string('contact_info', 255)->nullable();
                $table->string('website_url', 500)->nullable();
                $table->boolean('is_verified_partner')->default(false);
                $table->unsignedBigInteger('partner_verified_by')->nullable();
                $table->foreign('partner_verified_by', 'ic_travel_ver_fk')->references('id')->on('users')->nullOnDelete();
                $table->timestamp('partner_verified_at')->nullable();
                $table->string('publish_status', 30)->default('draft'); // draft, published
                $table->unsignedInteger('display_order')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        Schema::table('appointments', function (Blueprint $table) {
            if (! Schema::hasColumn('appointments', 'appointment_type')) {
                $table->string('appointment_type', 40)->default('in_person_consultation');
            }
            if (! Schema::hasColumn('appointments', 'duration_minutes')) {
                $table->unsignedSmallInteger('duration_minutes')->default(30);
            }
            if (! Schema::hasColumn('appointments', 'visitor_timezone')) {
                $table->string('visitor_timezone', 64)->nullable();
            }
            if (! Schema::hasColumn('appointments', 'meeting_link_enc')) {
                $table->text('meeting_link_enc')->nullable();
            }
        });

        Schema::table('patient_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('patient_documents', 'is_encrypted')) {
                $table->boolean('is_encrypted')->default(false);
            }
            if (! Schema::hasColumn('patient_documents', 'malware_scan_status')) {
                $table->string('malware_scan_status', 30)->default('not_scanned');
            }
            if (! Schema::hasColumn('patient_documents', 'retention_until')) {
                $table->timestamp('retention_until')->nullable();
            }
        });

        // Seed factual, non-partner travel & stay guidance rows (strictly is_verified_partner = false!)
        if (DB::table('international_travel_resources')->count() === 0) {
            DB::table('international_travel_resources')->insert([
                [
                    'resource_type' => 'transport',
                    'name' => 'Islamabad International Airport (ISB) Access',
                    'category_label' => 'Airport Transit Guidance',
                    'distance_from_clinic' => 'Approx. 35–45 mins by road to Satellite Town, Rawalpindi',
                    'description' => 'MAXCARE International coordinators can assist overseas patients with pre-arranged arrival guidance and local transport coordination upon confirmed travel itineraries.',
                    'contact_info' => null,
                    'website_url' => null,
                    'is_verified_partner' => false,
                    'publish_status' => 'published',
                    'display_order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'resource_type' => 'hotel',
                    'name' => 'Rawalpindi & Islamabad Hospitality Areas',
                    'category_label' => 'General Stay Guidance',
                    'distance_from_clinic' => '10–25 mins from Chandni Chowk, Satellite Town',
                    'description' => 'Patients commonly choose business hotels in Rawalpindi Saddar, Bahria Town, or Islamabad Blue Area / F-6 / F-7 sectors. No external hotel is displayed as an official MAXCARE partner until formally verified.',
                    'contact_info' => null,
                    'website_url' => null,
                    'is_verified_partner' => false,
                    'publish_status' => 'published',
                    'display_order' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('international_travel_resources');
        Schema::dropIfExists('international_case_notes');
        Schema::dropIfExists('international_case_status_histories');
    }
};
