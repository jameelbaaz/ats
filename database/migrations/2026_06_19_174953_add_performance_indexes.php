<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->index('status', 'applicants_status_index');
            $table->index('contact_email', 'applicants_contact_email_index');
            // Covers the myApplications base query: WHERE user_id = ? AND is_hidden = ?
            $table->index(['user_id', 'is_hidden'], 'applicants_user_id_is_hidden_index');
        });

        Schema::table('recruiter_delegates', function (Blueprint $table) {
            // Existing unique is (owner_id, delegate_id); a lone WHERE delegate_id = ? can't use it
            $table->index('delegate_id', 'recruiter_delegates_delegate_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropIndex('applicants_status_index');
            $table->dropIndex('applicants_contact_email_index');
            $table->dropIndex('applicants_user_id_is_hidden_index');
        });

        Schema::table('recruiter_delegates', function (Blueprint $table) {
            $table->dropIndex('recruiter_delegates_delegate_id_index');
        });
    }
};
