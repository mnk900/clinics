<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_e164', 25)->nullable()->after('email')->index();
            $table->boolean('is_active')->default(true)->after('password')->index();
            $table->text('two_factor_secret')->nullable()->after('is_active');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->timestamp('password_changed_at')->nullable()->after('two_factor_confirmed_at');
            $table->timestamp('last_login_at')->nullable()->after('password_changed_at');
            $table->softDeletes();
        });

        Schema::table('service_categories', function (Blueprint $table) {
            $table->integer('display_order')->default(0)->after('icon');
            $table->string('meta_title', 191)->nullable()->after('is_active');
            $table->string('meta_description', 320)->nullable()->after('meta_title');
            $table->foreignId('updated_by')->nullable()->after('meta_description')->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->index(['is_active', 'display_order']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->unsignedSmallInteger('buffer_minutes')->default(0)->after('duration_minutes');
            $table->string('price_type', 30)->default('starting_from')->after('buffer_minutes'); // fixed, starting_from, range, consultation_required
            $table->decimal('max_price', 10, 2)->nullable()->after('starting_price');
            $table->decimal('intl_starting_usd', 10, 2)->nullable()->after('max_price');
            $table->boolean('is_international_eligible')->default(false)->after('intl_starting_usd');
            $table->text('preparation_notes')->nullable()->after('benefits_json');
            $table->text('aftercare_notes')->nullable()->after('preparation_notes');
            $table->string('recovery_timeline', 191)->nullable()->after('aftercare_notes');
            $table->string('publish_status', 30)->default('published')->after('is_active'); // draft, pending_review, published, archived
            $table->foreignId('verified_by')->nullable()->after('publish_status')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->integer('display_order')->default(0)->after('verified_at');
            $table->string('meta_title', 191)->nullable()->after('display_order');
            $table->string('meta_description', 320)->nullable()->after('meta_title');
            $table->foreignId('created_by')->nullable()->after('meta_description')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->index(['category_id', 'publish_status', 'display_order'], 'services_cat_pub_order_idx');
            $table->index(['is_international_eligible', 'publish_status'], 'services_intl_pub_idx');
        });

        Schema::table('specialists', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('primary_branch_id')->nullable()->after('user_id')->constrained('branches')->nullOnDelete();
            $table->string('pmdc_number', 50)->nullable()->unique()->after('title');
            $table->unsignedTinyInteger('years_experience')->nullable()->after('qualification_summary');
            $table->json('languages_json')->nullable()->after('years_experience');
            $table->decimal('consultation_fee', 10, 2)->nullable()->after('avatar_path');
            $table->boolean('accepts_international')->default(true)->after('consultation_fee');
            $table->foreignId('verified_by')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->integer('display_order')->default(0)->after('verified_at');
            $table->softDeletes();
        });

        Schema::create('specialist_service', function (Blueprint $table) {
            $table->foreignId('specialist_id')->constrained('specialists')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->unsignedSmallInteger('custom_duration_minutes')->nullable();
            $table->primary(['specialist_id', 'service_id']);
        });

        Schema::create('specialist_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('specialist_id')->constrained('specialists')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0=Sun..6=Sat
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedTinyInteger('chair_capacity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['specialist_id', 'day_of_week', 'is_active'], 'spec_sched_lookup_idx');
        });

        Schema::table('clinic_hours', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->cascadeOnDelete();
            $table->unique(['branch_id', 'day_of_week'], 'clinic_hours_branch_day_unique');
        });

        Schema::table('before_after_cases', function (Blueprint $table) {
            $table->foreignId('specialist_id')->nullable()->after('service_id')->constrained('specialists')->nullOnDelete();
            $table->foreignId('patient_consent_id')->nullable()->after('specialist_id')->constrained('patient_consents')->nullOnDelete();
            $table->string('treatment_timeline', 150)->nullable()->after('case_summary');
            $table->string('publish_status', 30)->default('draft')->after('is_published');
            $table->foreignId('verified_by')->nullable()->after('publish_status')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->integer('display_order')->default(0)->after('verified_at');
            $table->softDeletes();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('specialist_id')->nullable()->constrained('specialists')->nullOnDelete();
            $table->string('display_name', 120);
            $table->string('patient_country', 60)->default('Pakistan');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('content');
            $table->string('source', 30)->default('verified_visit'); // verified_visit, google, international
            $table->string('publish_status', 30)->default('pending'); // pending, verified, published, rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['publish_status', 'rating']);
        });

        Schema::create('cms_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('page_type', 30)->default('info'); // legal, landing, info
            $table->string('title', 191);
            $table->longText('body_html');
            $table->string('version', 20)->default('2026.1');
            $table->string('publish_status', 30)->default('published'); // draft, pending_review, published, archived
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('meta_title', 191)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cms_page_id')->constrained('cms_pages')->cascadeOnDelete();
            $table->string('version', 20);
            $table->string('title', 191);
            $table->longText('body_html');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_notes', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('scope', 30)->default('general'); // general, service, international, camp
            $table->string('question', 255);
            $table->text('answer');
            $table->integer('display_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scope', 'is_published', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('cms_page_revisions');
        Schema::dropIfExists('cms_pages');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('specialist_schedules');
        Schema::dropIfExists('specialist_service');
    }
};
