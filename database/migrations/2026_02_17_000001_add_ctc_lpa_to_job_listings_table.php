<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // ctc_lpa intentionally not added to job_listings; it lives on applicants only
    }

    public function down(): void
    {
        //
    }
};

