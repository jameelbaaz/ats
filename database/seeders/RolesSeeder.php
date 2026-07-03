<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Applicant
            'jobs.apply',
            'jobs.bookmark',
            'applications.view',

            // Recruiter
            'jobs.create',
            'jobs.list',
            'activity.view',
            'pipeline.view',
            'roles.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $applicantRole = Role::firstOrCreate(['name' => 'Applicant']);
        $recruiterRole = Role::firstOrCreate(['name' => 'Recruiter']);
        $seniorRecruiterRole = Role::firstOrCreate(['name' => 'Senior Recruiter']);

        $applicantRole->syncPermissions([
            'jobs.apply',
            'jobs.bookmark',
            'applications.view',
        ]);

        $recruiterPermissions = [
            'jobs.create',
            'jobs.list',
            'activity.view',
            'pipeline.view',
            'roles.manage',
        ];

        $recruiterRole->syncPermissions($recruiterPermissions);
        $seniorRecruiterRole->syncPermissions($recruiterPermissions);
    }
}
