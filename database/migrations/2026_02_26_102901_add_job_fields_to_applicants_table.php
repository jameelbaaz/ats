<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->decimal('relevant_experience', 4, 1)->nullable()->after('ctc_lpa'); 
            // years (e.g., 2.5 years)

            $table->string('notice_period')->nullable()->after('relevant_experience'); 
            // e.g., Immediate, 15 Days, 30 Days

            $table->decimal('expected_salary_lpa', 6, 2)->nullable()->after('notice_period'); 
            // expected salary in LPA
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropColumn([
                'relevant_experience',
                'notice_period',
                'expected_salary_lpa'
            ]);
        });
    }
};