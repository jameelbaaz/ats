<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('linkedin_access_token')->nullable()->after('remember_token');
            $table->text('linkedin_refresh_token')->nullable()->after('linkedin_access_token');
            $table->timestamp('linkedin_token_expires_at')->nullable()->after('linkedin_refresh_token');
            $table->string('linkedin_person_urn')->nullable()->after('linkedin_token_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'linkedin_access_token',
                'linkedin_refresh_token',
                'linkedin_token_expires_at',
                'linkedin_person_urn',
            ]);
        });
    }
};
