<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // no-op: ctc_lpa was removed from job_listings
    }

    public function down(): void
    {
        //
    }
};

