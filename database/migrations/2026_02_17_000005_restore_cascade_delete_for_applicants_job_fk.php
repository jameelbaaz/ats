<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropForeign(['job_id']);
        });

        DB::table('applicants')->whereNull('job_id')->delete();
        DB::statement('ALTER TABLE applicants MODIFY job_id BIGINT UNSIGNED NOT NULL');

        Schema::table('applicants', function (Blueprint $table) {
            $table->foreign('job_id')->references('id')->on('job_listings')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropForeign(['job_id']);
        });

        DB::statement('ALTER TABLE applicants MODIFY job_id BIGINT UNSIGNED NULL');

        Schema::table('applicants', function (Blueprint $table) {
            $table->foreign('job_id')->references('id')->on('job_listings')->nullOnDelete();
        });
    }
};

