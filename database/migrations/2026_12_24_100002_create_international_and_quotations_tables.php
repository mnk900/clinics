<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('international_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_no', 32)->unique();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->unsignedBigInteger('source_enquiry_id')->nullable()->index();
            $table->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_specialist_id')->nullable()->constrained('specialists')->nullOnDelete();
            $table->foreignId('primary_service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->char('origin_country_code', 2)->default('GB');
            $table->char('preferred_currency', 3)->default('USD');
            $table->date('preferred_arrival_date')->nullable();
            $table->unsignedSmallInteger('estimated_stay_days')->nullable();
            $table->boolean('needs_airport_pickup')->default(false);
            $table->boolean('needs_hotel_assistance')->default(false);
            $table->boolean('needs_visa_letter')->default(false);
            $table->text('flight_details_enc')->nullable();
            $table->text('hotel_details_enc')->nullable();
            $table->longText('clinical_summary_enc')->nullable();
            $table->string('status', 35)->default('intake'); // intake, clinical_review, quotation_draft, quotation_sent, accepted, travel_scheduled, in_treatment, post_op_followup, closed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'coordinator_id']);
            $table->index(['origin_country_code', 'created_at']);
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quote_no', 40)->unique();
            $table->foreignId('international_case_id')->constrained('international_cases')->restrictOnDelete();
            $table->unsignedTinyInteger('version_number')->default(1);
            $table->char('access_token_hash', 64)->unique();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate_to_pkr', 12, 4)->default(278.0000);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->date('valid_until')->nullable();
            $table->text('clinical_assumptions')->nullable();
            $table->text('inclusions_exclusions')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->string('status', 35)->default('draft'); // draft, pending_clinical_review, pending_approval, approved, sent, viewed, accepted, revision_requested, expired, rejected
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('clinically_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('clinically_verified_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('patient_responded_at')->nullable();
            $table->text('patient_response_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['international_case_id', 'version_number'], 'quote_case_version_unique');
            $table->index(['status', 'valid_until']);
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('item_type', 30)->default('procedure'); // procedure, diagnostic, medication, hotel, transfer, other
            $table->string('description', 255);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('international_cases');
    }
};
