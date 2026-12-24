<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            if (! Schema::hasColumn('services', 'conditions_addressed_json')) {
                $table->json('conditions_addressed_json')->nullable();
            }
            if (! Schema::hasColumn('services', 'patient_suitability')) {
                $table->text('patient_suitability')->nullable();
            }
            if (! Schema::hasColumn('services', 'assessment_requirements')) {
                $table->text('assessment_requirements')->nullable();
            }
            if (! Schema::hasColumn('services', 'procedure_stages_json')) {
                $table->json('procedure_stages_json')->nullable();
            }
            if (! Schema::hasColumn('services', 'expected_visits')) {
                $table->string('expected_visits', 191)->nullable();
            }
            if (! Schema::hasColumn('services', 'risks_and_limitations')) {
                $table->text('risks_and_limitations')->nullable();
            }
            if (! Schema::hasColumn('services', 'image_alt_text')) {
                $table->string('image_alt_text', 255)->nullable();
            }
            if (! Schema::hasColumn('services', 'canonical_url')) {
                $table->string('canonical_url', 500)->nullable();
            }
            if (! Schema::hasColumn('services', 'og_title')) {
                $table->string('og_title', 191)->nullable();
            }
            if (! Schema::hasColumn('services', 'og_description')) {
                $table->string('og_description', 320)->nullable();
            }
            if (! Schema::hasColumn('services', 'og_image_path')) {
                $table->string('og_image_path', 255)->nullable();
            }
        });

        Schema::table('specialists', function (Blueprint $table) {
            if (! Schema::hasColumn('specialists', 'specialization')) {
                $table->string('specialization', 191)->nullable();
            }
            if (! Schema::hasColumn('specialists', 'verified_credentials')) {
                $table->text('verified_credentials')->nullable();
            }
            if (! Schema::hasColumn('specialists', 'areas_of_practice_json')) {
                $table->json('areas_of_practice_json')->nullable();
            }
            if (! Schema::hasColumn('specialists', 'availability_summary')) {
                $table->string('availability_summary', 255)->nullable();
            }
            if (! Schema::hasColumn('specialists', 'appointment_url')) {
                $table->string('appointment_url', 500)->nullable();
            }
            if (! Schema::hasColumn('specialists', 'publish_status')) {
                $table->string('publish_status', 30)->default('pending_review')->index();
            }
            if (! Schema::hasColumn('specialists', 'avatar_alt_text')) {
                $table->string('avatar_alt_text', 255)->nullable();
            }
            if (! Schema::hasColumn('specialists', 'meta_title')) {
                $table->string('meta_title', 191)->nullable();
            }
            if (! Schema::hasColumn('specialists', 'meta_description')) {
                $table->string('meta_description', 320)->nullable();
            }
            if (! Schema::hasColumn('specialists', 'canonical_url')) {
                $table->string('canonical_url', 500)->nullable();
            }
            if (! Schema::hasColumn('specialists', 'og_title')) {
                $table->string('og_title', 191)->nullable();
            }
            if (! Schema::hasColumn('specialists', 'og_description')) {
                $table->string('og_description', 320)->nullable();
            }
        });

        // Backfill already-active seeded specialists as published so existing live profiles continue displaying
        DB::table('specialists')
            ->where('is_active', true)
            ->where('publish_status', 'pending_review')
            ->update(['publish_status' => 'published']);

        Schema::table('before_after_cases', function (Blueprint $table) {
            if (! Schema::hasColumn('before_after_cases', 'service_category_id')) {
                $table->foreignId('service_category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            }
            if (! Schema::hasColumn('before_after_cases', 'original_before_path')) {
                $table->string('original_before_path', 255)->nullable();
            }
            if (! Schema::hasColumn('before_after_cases', 'original_after_path')) {
                $table->string('original_after_path', 255)->nullable();
            }
            if (! Schema::hasColumn('before_after_cases', 'before_alt_text')) {
                $table->string('before_alt_text', 255)->nullable();
            }
            if (! Schema::hasColumn('before_after_cases', 'after_alt_text')) {
                $table->string('after_alt_text', 255)->nullable();
            }
            if (! Schema::hasColumn('before_after_cases', 'consent_withdrawn_at')) {
                $table->timestamp('consent_withdrawn_at')->nullable();
            }
            if (! Schema::hasColumn('before_after_cases', 'consent_withdrawn_by')) {
                $table->foreignId('consent_withdrawn_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('before_after_cases', 'consent_withdrawal_reason')) {
                $table->string('consent_withdrawal_reason', 255)->nullable();
            }
        });

        Schema::table('cms_pages', function (Blueprint $table) {
            if (! Schema::hasColumn('cms_pages', 'canonical_url')) {
                $table->string('canonical_url', 500)->nullable();
            }
            if (! Schema::hasColumn('cms_pages', 'og_title')) {
                $table->string('og_title', 191)->nullable();
            }
            if (! Schema::hasColumn('cms_pages', 'og_description')) {
                $table->string('og_description', 320)->nullable();
            }
            if (! Schema::hasColumn('cms_pages', 'og_image_path')) {
                $table->string('og_image_path', 255)->nullable();
            }
        });

        Schema::table('service_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('service_categories', 'canonical_url')) {
                $table->string('canonical_url', 500)->nullable();
            }
            if (! Schema::hasColumn('service_categories', 'og_title')) {
                $table->string('og_title', 191)->nullable();
            }
            if (! Schema::hasColumn('service_categories', 'og_description')) {
                $table->string('og_description', 320)->nullable();
            }
            if (! Schema::hasColumn('service_categories', 'og_image_path')) {
                $table->string('og_image_path', 255)->nullable();
            }
            if (! Schema::hasColumn('service_categories', 'image_alt_text')) {
                $table->string('image_alt_text', 255)->nullable();
            }
        });

        // Ensure 'about-maxcare' CMS page exists with factual, non-fabricated baseline content
        if (! DB::table('cms_pages')->where('slug', 'about-maxcare')->exists()) {
            DB::table('cms_pages')->insert([
                'slug' => 'about-maxcare',
                'page_type' => 'editorial',
                'title' => 'About MAXCARE Clinics',
                'body_html' => '<h2>Care Comes First, Confidence Follows</h2><p>MAXCARE Clinics in Satellite Town, Rawalpindi provides structured clinical care across Dental Care, Aesthetics &amp; Dermatology, and Hair Restoration. Every consultation is grounded in thorough diagnostic assessment, clear clinical communication, and transparent treatment planning.</p><h2>Clinical Governance &amp; Patient Privacy</h2><p>Treatment plans, clinical suitability, and fee estimates are reviewed directly with patients prior to any procedure. Patient records, medical histories, and photography permissions are handled under strict role-based confidentiality controls.</p>',
                'version' => '1.0',
                'publish_status' => 'published',
                'meta_title' => 'About MAXCARE Clinics | Rawalpindi Healthcare & Clinical Governance',
                'meta_description' => 'Learn about MAXCARE Clinics in Satellite Town, Rawalpindi — our clinical philosophy, specialties, and commitment to patient safety and privacy.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Non-destructive rollback helper for dev environments
        Schema::table('services', function (Blueprint $table) {
            $cols = array_filter([
                'conditions_addressed_json', 'patient_suitability', 'assessment_requirements',
                'procedure_stages_json', 'expected_visits', 'risks_and_limitations',
                'image_alt_text', 'canonical_url', 'og_title', 'og_description', 'og_image_path',
            ], fn ($c) => Schema::hasColumn('services', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
