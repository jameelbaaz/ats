<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recruiter_delegates', function (Blueprint $table) {
            // MySQL uses the composite unique as the backing index for the owner_id FK.
            // Add standalone indexes first so FK backing is covered, then drop the composite.
            $table->index('owner_id', 'rd_owner_idx');
            $table->index('delegate_id', 'rd_delegate_idx');
            $table->dropUnique(['owner_id', 'delegate_id']);

            $table->foreignId('job_id')
                ->nullable()
                ->after('owner_id')
                ->constrained('job_listings')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('recruiter_delegates', function (Blueprint $table) {
            $table->dropForeign(['job_id']);
            $table->dropColumn('job_id');
            $table->unique(['owner_id', 'delegate_id']);
            $table->dropIndex('rd_owner_idx');
            $table->dropIndex('rd_delegate_idx');
        });
    }
};
