<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'failed_login_attempts')) {
                $table->unsignedSmallInteger('failed_login_attempts')->default(0)->after('is_active');
            }
            if (! Schema::hasColumn('users', 'locked_until')) {
                $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            }
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_logs', 'previous_hash')) {
                $table->char('previous_hash', 64)->nullable()->after('user_agent');
            }
            if (! Schema::hasColumn('audit_logs', 'record_hash')) {
                $table->char('record_hash', 64)->nullable()->index('audit_record_hash_idx')->after('previous_hash');
            }
        });

        Schema::table('patients', function (Blueprint $table) {
            if (! Schema::hasColumn('patients', 'erasure_requested_at')) {
                $table->timestamp('erasure_requested_at')->nullable()->after('updated_by');
            }
            if (! Schema::hasColumn('patients', 'anonymized_at')) {
                $table->timestamp('anonymized_at')->nullable()->after('erasure_requested_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $cols = array_values(array_filter(['erasure_requested_at', 'anonymized_at'], fn ($c) => Schema::hasColumn('patients', $c)));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            if (Schema::hasColumn('audit_logs', 'record_hash')) {
                $table->dropIndex('audit_record_hash_idx');
            }
            $cols = array_values(array_filter(['previous_hash', 'record_hash'], fn ($c) => Schema::hasColumn('audit_logs', $c)));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_values(array_filter(['failed_login_attempts', 'locked_until'], fn ($c) => Schema::hasColumn('users', $c)));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
