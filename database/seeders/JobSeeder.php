<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;


class JobSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //Load the joblistings  from file
        $jobListings = include database_path('/seeders/data/job_listings.php');

        // Get the test user ID
        $testUserId = User::where('email', 'test@gmail.com')->value('id');

        // Get all other UserIds from user
        $userIds = User::where('email','!=', 'test@gmail.com')->pluck('id')->toArray();

foreach ($jobListings as $index => &$listing) {

    $listing['user_id'] = $index < 2
        ? $testUserId
        : ($userIds[array_rand($userIds)] ?? $testUserId);

    // ✅ MUST be on ALL rows
    $listing['created_at'] = now();
    $listing['updated_at'] = now();
}


        // foreach($jobListings as $index=>&$listing){
        //     if($index<2){
        //         // Assign the first two listings to test user
        //         $listing['user_id']= $testUserId;
        //     }else{
        //         // Assign user id to listing
        //         $listing['user_id'] = $userIds[array_rand($userIds)];   

        //          // Add timestaps
        //         $listing['created_at'] = now();
        //         $listing['updated_at'] = now();        
        //     }          
        // }

        // Insert job listing
        DB::table('job_listings')->insert($jobListings);
        echo "Jobs created successfully";
    }
}
