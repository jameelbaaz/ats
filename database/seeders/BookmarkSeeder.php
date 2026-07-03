<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Job;
use App\Models\User;

class BookmarkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //Get the test user
        $testUser = User::where('email', 'test@gmail.com')->firstOrFail();

        // Get all jobs ids
        $jobsIds = Job::pluck('id')->toArray();

        // Randomly select jobs to bookmark
        $randomJobIds = array_rand($jobsIds, 3);

        // Attach selected jobs as bookmark for test user
        foreach($randomJobIds as $jobId){
            $testUser->bookmarkedJobs()->attach($jobsIds[$jobId]);
        }

    }
}
