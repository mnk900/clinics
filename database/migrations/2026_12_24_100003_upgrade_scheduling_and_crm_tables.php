<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE appointments MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE inquiries MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'new'");
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('reference_no')->constrained('branches')->nullOnDelete();
            $table->foreignId('patient_id')->nullable()->after('branch_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('international_case_id')->nullable()->after('service_id')->constrained('international_cases')->nullOnDelete();
            $table->unsignedBigInteger('rescheduled_from_id')->nullable()->after('international_case_id');
            $table->foreignId('patient_consent_id')->nullable()->after('rescheduled_from_id')->constrained('patient_consents')->nullOnDelete();
            $table->time('start_time')->nullable()->after('appointment_time_slot');
            $table->time('end_time')->nullable()->after('start_time');
            $table->unsignedSmallInteger('duration_minutes')->default(30)->after('end_time');
            $table->string('visit_type', 30)->default('in_clinic')->after('duration_minutes'); // in_clinic, video_consultation, follow_up
            $table->string('booking_source', 30)->default('web')->after('visit_type'); // web, portal, reception, phone, whatsapp, camp_referral, international
            $table->text('patient_notes_enc')->nullable()->after('patient_notes');
            $table->text('internal_notes_enc')->nullable()->after('patient_notes_enc');
            $table->string('cancellation_reason', 255)->nullable()->after('status');
            $table->timestamp('confirmed_at')->nullable()->after('cancellation_reason');
            $table->foreignId('confirmed_by')->nullable()->after('confirmed_at')->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('confirmed_by')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->softDeletes();

            $table->index(['appointment_date', 'status'], 'apts_date_status_idx');
            $table->index(['specialist_id', 'appointment_date', 'start_time'], 'apts_spec_date_time_idx');
            $table->index(['patient_id', 'appointment_date'], 'apts_patient_date_idx');
        });

        Schema::table('blocked_slots', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->after('reason')->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->index(['date', 'specialist_id'], 'blocked_date_spec_idx');
        });

        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('reference_no', 32)->nullable()->unique()->after('id');
            $table->foreignId('patient_id')->nullable()->after('reference_no')->constrained('patients')->restrictOnDelete();
            $table->foreignId('preferred_specialist_id')->nullable()->after('service_id')->constrained('specialists')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->after('preferred_specialist_id')->constrained('users')->nullOnDelete();
            $table->foreignId('converted_appointment_id')->nullable()->after('assigned_to')->constrained('appointments')->nullOnDelete();
            $table->string('source_channel', 30)->default('website')->after('converted_appointment_id'); // website, whatsapp, phone, international, camp_referral, walk_in
            $table->string('enquiry_type', 30)->default('general')->after('source_channel'); // general, clinical, pricing, international, camp
            $table->string('priority', 20)->default('normal')->after('enquiry_type'); // low, normal, high, urgent
            $table->string('utm_source', 100)->nullable()->after('priority');
            $table->string('utm_campaign', 100)->nullable()->after('utm_source');
            $table->text('message_enc')->nullable()->after('message');
            $table->timestamp('sla_due_at')->nullable()->after('status');
            $table->timestamp('first_responded_at')->nullable()->after('sla_due_at');
            $table->timestamp('next_followup_at')->nullable()->after('first_responded_at');
            $table->foreignId('created_by')->nullable()->after('next_followup_at')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->softDeletes();

            $table->index(['status', 'assigned_to', 'sla_due_at'], 'inq_status_assign_sla_idx');
            $table->index(['source_channel', 'created_at'], 'inq_channel_created_idx');
        });

        Schema::create('enquiry_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained('inquiries')->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('channel', 30)->default('phone'); // phone, whatsapp, email, in_person, internal_note
            $table->text('summary_enc');
            $table->timestamp('next_action_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_followups');
    }
};
