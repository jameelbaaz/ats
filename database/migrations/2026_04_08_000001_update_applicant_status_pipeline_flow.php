<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->enum('status', [
                'scheduled_interview',
                'in_review',
                'selected',
                'not_selected',
            ])->default('scheduled_interview')->change();
        });

        DB::table('applicants')
            ->where('status', 'rejected')
            ->update(['status' => 'not_selected']);
    }

    public function down(): void
    {
        DB::table('applicants')
            ->where('status', 'in_review')
            ->update(['status' => 'scheduled_interview']);

        DB::table('applicants')
            ->where('status', 'not_selected')
            ->update(['status' => 'rejected']);

        Schema::table('applicants', function (Blueprint $table) {
            $table->enum('status', [
                'scheduled_interview',
                'selected',
                'rejected',
            ])->default('scheduled_interview')->change();
        });
    }
};
