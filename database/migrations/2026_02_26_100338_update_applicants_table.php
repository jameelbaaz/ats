<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            // Drop old columns
            $table->dropColumn([
                'is_next_interview',
                'owner_notes',
                'next_process_text',
                'next_process_date',
                'activity_updated_by',
                'activity_updated_at'
            ]);

            // Add new column
            $table->decimal('ctc_lpa', 10, 2)->nullable()->after('id'); 
            // change "after('id')" to position where you want
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            // Recreate dropped columns (rollback support)

            $table->boolean('is_next_interview')->default(0);
            $table->text('owner_notes')->nullable();
            $table->text('next_process_text')->nullable();
            $table->date('next_process_date')->nullable();
            $table->unsignedBigInteger('activity_updated_by')->nullable();
            $table->timestamp('activity_updated_at')->nullable();

            // Remove ctc_lpa
            $table->dropColumn('ctc_lpa');
        });
    }
};