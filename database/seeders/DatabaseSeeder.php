<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Tuncate tables
       // Disable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
 
            // Truncate tables
            DB::table('job_listings')->truncate();
            DB::table('users')->truncate();
            DB::table('job_user_bookmark')->truncate();
            DB::table('applicants')->truncate();
 
            // Re-enable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
 
            $this->call(TestUserSeeder::class);
            $this->call(RandomUserSeeder::class);
            $this->call(RolesSeeder::class);
           
            $this->call(JobSeeder::class);
            $this->call(BookmarkSeeder::class);
            $this->call(DemoRecruiterSeeder::class);

            
    }
}
