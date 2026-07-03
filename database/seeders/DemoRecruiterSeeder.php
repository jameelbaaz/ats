<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\Job;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class DemoRecruiterSeeder extends Seeder
{
    public function run(): void
    {
        // Clear Spatie permission cache so role assignments take effect immediately
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // ── Demo users ────────────────────────────────────────────────────
        $recruiter = User::firstOrCreate(
            ['email' => 'recruiter@demo.com'],
            [
                'name'              => 'Sarah Mitchell',
                'email_verified_at' => now(),
                'password'          => Hash::make('password'),
            ]
        );
        $recruiter->syncRoles(['Recruiter']);

        $senior = User::firstOrCreate(
            ['email' => 'senior@demo.com'],
            [
                'name'              => 'James Wilson',
                'email_verified_at' => now(),
                'password'          => Hash::make('password'),
            ]
        );
        $senior->syncRoles(['Senior Recruiter']);

        // ── Jobs for Recruiter (Sarah) ────────────────────────────────────
        $recruiterJobs = $this->createJobs($recruiter->id, [
            [
                'title'               => 'Frontend Developer',
                'company_name'        => 'Nexora Tech',
                'job_type'            => 'Full-Time',
                'city'                => 'Bengaluru',
                'state'               => 'Karnataka',
                'salary'              => 1000000,
                                'contact_email'       => 'hr@nexoratech.com',
                'contact_phone'       => '9876543210',
                'description'         => 'We are looking for a skilled Frontend Developer to join our growing product team.',
                'requirements'        => 'React, TypeScript, CSS, REST APIs, 2+ years experience',
                'benefits'            => 'Health insurance, flexible hours, remote Fridays',
                'company_description' => 'Nexora Tech builds SaaS tools for mid-market businesses.',
                'tags'                => 'react,frontend,typescript',
                'created_at'          => now()->subDays(30),
            ],
            [
                'title'               => 'Product Manager',
                'company_name'        => 'Nexora Tech',
                'job_type'            => 'Full-Time',
                'city'                => 'Pune',
                'state'               => 'Maharashtra',
                'salary'              => 1750000,
                                'contact_email'       => 'hr@nexoratech.com',
                'contact_phone'       => '9876543210',
                'description'         => 'Drive product strategy and roadmap for our flagship platform.',
                'requirements'        => 'Product roadmap, agile, stakeholder management, 4+ years PM experience',
                'benefits'            => 'ESOPs, health cover, annual bonus',
                'company_description' => 'Nexora Tech builds SaaS tools for mid-market businesses.',
                'tags'                => 'product,management,agile',
                'created_at'          => now()->subDays(20),
            ],
            [
                'title'               => 'DevOps Engineer',
                'company_name'        => 'Nexora Tech',
                'job_type'            => 'Contract',
                'city'                => 'Remote',
                'state'               => 'India',
                'salary'              => 1150000,
                                'contact_email'       => 'hr@nexoratech.com',
                'contact_phone'       => '9876543210',
                'description'         => '6-month contract to set up CI/CD pipelines and cloud infrastructure.',
                'requirements'        => 'AWS, Docker, Kubernetes, Terraform, Linux',
                'benefits'            => 'Flexible schedule, remote work',
                'company_description' => 'Nexora Tech builds SaaS tools for mid-market businesses.',
                'tags'                => 'devops,aws,kubernetes',
                'expires_at'          => now()->addDays(45),
                'created_at'          => now()->subDays(10),
            ],
        ]);

        // ── Jobs for Senior Recruiter (James) ────────────────────────────
        $seniorJobs = $this->createJobs($senior->id, [
            [
                'title'               => 'Backend Engineer',
                'company_name'        => 'Quantum Systems',
                'job_type'            => 'Full-Time',
                'city'                => 'Hyderabad',
                'state'               => 'Telangana',
                'salary'              => 1400000,
                                'contact_email'       => 'talent@quantumsys.in',
                'contact_phone'       => '9123456789',
                'description'         => 'Join our backend team to build scalable APIs for financial services.',
                'requirements'        => 'Node.js or Laravel, PostgreSQL, Redis, microservices, 3+ years',
                'benefits'            => 'WFH 2 days/week, health + dental, relocation allowance',
                'company_description' => 'Quantum Systems delivers financial tech infrastructure for banks and fintechs.',
                'tags'                => 'backend,nodejs,laravel,fintech',
                'created_at'          => now()->subDays(45),
            ],
            [
                'title'               => 'Data Analyst',
                'company_name'        => 'Quantum Systems',
                'job_type'            => 'Full-Time',
                'city'                => 'Chennai',
                'state'               => 'Tamil Nadu',
                'salary'              => 900000,
                                'contact_email'       => 'talent@quantumsys.in',
                'contact_phone'       => '9123456789',
                'description'         => 'Analyse large financial datasets to generate actionable insights.',
                'requirements'        => 'SQL, Python, Tableau, statistics, 2+ years',
                'benefits'            => 'Annual bonus, health insurance, training budget',
                'company_description' => 'Quantum Systems delivers financial tech infrastructure for banks and fintechs.',
                'tags'                => 'data,analytics,python,sql',
                'created_at'          => now()->subDays(35),
            ],
            [
                'title'               => 'UX Designer',
                'company_name'        => 'Quantum Systems',
                'job_type'            => 'Part-Time',
                'city'                => 'Mumbai',
                'state'               => 'Maharashtra',
                'salary'              => 750000,
                                'contact_email'       => 'talent@quantumsys.in',
                'contact_phone'       => '9123456789',
                'description'         => 'Design intuitive interfaces for our web and mobile banking products.',
                'requirements'        => 'Figma, user research, prototyping, design systems',
                'benefits'            => 'Remote friendly, flexible hours',
                'company_description' => 'Quantum Systems delivers financial tech infrastructure for banks and fintechs.',
                'tags'                => 'ux,design,figma',
                'expires_at'          => now()->subDays(5), // expired
                'created_at'          => now()->subDays(60),
            ],
            [
                'title'               => 'QA Engineer',
                'company_name'        => 'Quantum Systems',
                'job_type'            => 'Full-Time',
                'city'                => 'Bengaluru',
                'state'               => 'Karnataka',
                'salary'              => 1000000,
                                'contact_email'       => 'talent@quantumsys.in',
                'contact_phone'       => '9123456789',
                'description'         => 'Ensure quality across our platform through automated and manual testing.',
                'requirements'        => 'Selenium, Cypress, API testing, Jira, 2+ years',
                'benefits'            => 'Full health cover, WFH option, team lunches',
                'company_description' => 'Quantum Systems delivers financial tech infrastructure for banks and fintechs.',
                'tags'                => 'qa,testing,automation',
                'created_at'          => now()->subDays(15),
            ],
        ]);

        // ── Applicants for Recruiter's jobs ──────────────────────────────
        $this->createApplicants($recruiterJobs[0]->id, [
            ['name' => 'Arjun Sharma',    'email' => 'arjun.sharma@email.com',    'status' => 'selected',            'daysAgo' => 28, 'interview' => now()->subDays(10)],
            ['name' => 'Priya Nair',      'email' => 'priya.nair@email.com',      'status' => 'scheduled_interview', 'daysAgo' => 22, 'interview' => now()->addDays(2)],
            ['name' => 'Rohit Verma',     'email' => 'rohit.verma@email.com',     'status' => 'in_review',           'daysAgo' => 18],
            ['name' => 'Sneha Joshi',     'email' => 'sneha.joshi@email.com',     'status' => 'in_review',           'daysAgo' => 15],
            ['name' => 'Karthik Raj',     'email' => 'karthik.raj@email.com',     'status' => 'not_selected',        'daysAgo' => 25],
            ['name' => 'Meera Pillai',    'email' => 'meera.pillai@email.com',    'status' => 'scheduled_interview',                  'daysAgo' => 5],
        ]);

        $this->createApplicants($recruiterJobs[1]->id, [
            ['name' => 'Aditya Kulkarni', 'email' => 'aditya.k@email.com',        'status' => 'in_review',           'daysAgo' => 18],
            ['name' => 'Divya Menon',     'email' => 'divya.menon@email.com',     'status' => 'scheduled_interview', 'daysAgo' => 14, 'interview' => now()->addDays(4)],
            ['name' => 'Farhan Sheikh',   'email' => 'farhan.s@email.com',        'status' => 'scheduled_interview',                  'daysAgo' => 8],
        ]);

        $this->createApplicants($recruiterJobs[2]->id, [
            ['name' => 'Lakshmi Rajan',   'email' => 'lakshmi.r@email.com',       'status' => 'selected',            'daysAgo' => 7],
            ['name' => 'Vijay Anand',     'email' => 'vijay.anand@email.com',     'status' => 'not_selected',        'daysAgo' => 9],
        ]);

        // ── Applicants for Senior's jobs ──────────────────────────────────
        $this->createApplicants($seniorJobs[0]->id, [
            ['name' => 'Pooja Desai',     'email' => 'pooja.desai@email.com',     'status' => 'selected',            'daysAgo' => 40, 'interview' => now()->subDays(20)],
            ['name' => 'Sandeep Kumar',   'email' => 'sandeep.k@email.com',       'status' => 'selected',            'daysAgo' => 38, 'interview' => now()->subDays(18)],
            ['name' => 'Nisha Gupta',     'email' => 'nisha.gupta@email.com',     'status' => 'not_selected',        'daysAgo' => 42, 'interview' => now()->subDays(22)],
            ['name' => 'Amit Tiwari',     'email' => 'amit.tiwari@email.com',     'status' => 'scheduled_interview', 'daysAgo' => 10, 'interview' => now()->addDays(1)],
            ['name' => 'Ritu Saxena',     'email' => 'ritu.saxena@email.com',     'status' => 'in_review',           'daysAgo' => 8],
            ['name' => 'Manish Bhatt',    'email' => 'manish.bhatt@email.com',    'status' => 'in_review',           'daysAgo' => 7],
            ['name' => 'Kavitha S',       'email' => 'kavitha.s@email.com',       'status' => 'scheduled_interview',                  'daysAgo' => 3],
        ]);

        $this->createApplicants($seniorJobs[1]->id, [
            ['name' => 'Deepak Rao',      'email' => 'deepak.rao@email.com',      'status' => 'in_review',           'daysAgo' => 30],
            ['name' => 'Ananya Das',      'email' => 'ananya.das@email.com',      'status' => 'scheduled_interview', 'daysAgo' => 25, 'interview' => now()->addDays(3)],
            ['name' => 'Suresh Mohan',    'email' => 'suresh.m@email.com',        'status' => 'not_selected',        'daysAgo' => 33],
            ['name' => 'Isha Kapoor',     'email' => 'isha.kapoor@email.com',     'status' => 'scheduled_interview',                  'daysAgo' => 6],
        ]);

        $this->createApplicants($seniorJobs[2]->id, [
            ['name' => 'Tanvi Mehta',     'email' => 'tanvi.mehta@email.com',     'status' => 'not_selected',        'daysAgo' => 55],
            ['name' => 'Rahul Pandey',    'email' => 'rahul.pandey@email.com',    'status' => 'not_selected',        'daysAgo' => 58],
        ]);

        $this->createApplicants($seniorJobs[3]->id, [
            ['name' => 'Vikram Singh',    'email' => 'vikram.singh@email.com',    'status' => 'in_review',           'daysAgo' => 12],
            ['name' => 'Pallavi Jain',    'email' => 'pallavi.jain@email.com',    'status' => 'in_review',           'daysAgo' => 11],
            ['name' => 'Girish Naik',     'email' => 'girish.naik@email.com',     'status' => 'scheduled_interview',                  'daysAgo' => 4],
        ]);

        $this->command->info('');
        $this->command->info('  ✅  Demo accounts created:');
        $this->command->info('');
        $this->command->line('  Role             : Recruiter');
        $this->command->line('  Email            : recruiter@demo.com');
        $this->command->line('  Password         : password');
        $this->command->info('');
        $this->command->line('  Role             : Senior Recruiter');
        $this->command->line('  Email            : senior@demo.com');
        $this->command->line('  Password         : password');
        $this->command->info('');
    }

    /** @return Job[] */
    private function createJobs(int $userId, array $jobs): array
    {
        $created = [];
        foreach ($jobs as $data) {
            $data['user_id']    = $userId;
            $data['updated_at'] = $data['created_at'] ?? now();
            $data['created_at'] = $data['created_at'] ?? now();
            $data['remote']     = $data['remote'] ?? 0;
            $data['address']    = $data['address'] ?? '';
            $data['zipcode']    = $data['zipcode'] ?? '';

            $created[] = Job::create($data);
        }
        return $created;
    }

    private function createApplicants(int $jobId, array $applicants): void
    {
        foreach ($applicants as $data) {
            $appliedAt = Carbon::now()->subDays($data['daysAgo']);

            // Each applicant needs a user account (applicant role / no role)
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'              => $data['name'],
                    'email_verified_at' => $appliedAt,
                    'password'          => Hash::make('password'),
                ]
            );

            Applicant::firstOrCreate(
                ['contact_email' => $data['email'], 'job_id' => $jobId],
                [
                    'user_id'                => $user->id,
                    'full_name'              => $data['name'],
                    'contact_phone'          => '98' . rand(10000000, 99999999),
                    'message'                => 'I am very interested in this position and believe my background is a strong match.',
                    'status'                 => $data['status'] ?? 'scheduled_interview',
                    'location'               => 'India',
                    'resume_path'            => '',
                    'data_retention_consent' => true,
                    'data_retention_consented_at' => $appliedAt,
                    'interview_scheduled_at' => $data['interview'] ?? null,
                    'created_at'             => $appliedAt,
                    'updated_at'             => $appliedAt,
                ]
            );
        }
    }
}
