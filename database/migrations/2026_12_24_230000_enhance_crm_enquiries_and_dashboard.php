<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            if (! Schema::hasColumn('inquiries', 'assigned_clinician_id')) {
                $table->unsignedBigInteger('assigned_clinician_id')->nullable()->index();
            }
        });

        if (! Schema::hasTable('inquiry_status_histories')) {
            Schema::create('inquiry_status_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('inquiry_id');
                $table->foreign('inquiry_id', 'inq_hist_inq_fk')->references('id')->on('inquiries')->cascadeOnDelete();
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->foreign('changed_by', 'inq_hist_usr_fk')->references('id')->on('users')->nullOnDelete();
                $table->text('note')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_status_histories');
    }
};
