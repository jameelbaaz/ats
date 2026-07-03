<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->string('interview_outcome', 20)->nullable()->after('meeting_link');
            $table->text('interview_feedback')->nullable()->after('interview_outcome');
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropColumn(['interview_outcome', 'interview_feedback']);
        });
    }
};
