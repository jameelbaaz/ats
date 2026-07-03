<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\ApplicantController;
use App\Http\Controllers\LinkedInController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RecruiterDelegateController;

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;



Route::get('/', [HomeController::class,'index'])->name('home');

Route::get('/jobs/search', [JobController::class, 'search'])->name('jobs.search');

// Route::resource('jobs', JobController::class);
Route::resource('jobs', JobController::class)
    ->middleware(['auth', 'permission:pipeline.view'])
    ->only(['create', 'store', 'edit', 'update', 'destroy']);

Route::resource('jobs', JobController::class)
    ->except(['create', 'store', 'edit', 'update', 'destroy']);
    

// Guest Middleware
Route::middleware('guest')->group(function(){
    // Register
    Route::get('/register', [RegisterController::class, 'register'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    // Login
    Route::get('/login', [LoginController::class, 'login'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'permission:pipeline.view'])->group(function () {
    Route::get('/linkedin/connect', [LinkedInController::class, 'connect'])->name('linkedin.connect');
    Route::get('/linkedin/callback', [LinkedInController::class, 'callback'])->name('linkedin.callback');
});

Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard')->middleware('auth');
Route::get('/dashboard/recruitment', [DashboardController::class, 'recruitment'])
    ->name('dashboard.recruitment')
    ->middleware(['auth', 'permission:pipeline.view']);
Route::get('/dashboard/recruiter', [DashboardController::class, 'recruiterDashboard'])
    ->name('dashboard.recruiter')
    ->middleware(['auth', 'permission:pipeline.view']);
Route::get('/dashboard/datatable', [DashboardController::class, 'datatable'])
    ->name('dashboard.datatable')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::post('/dashboard/bulk-status', [DashboardController::class, 'bulkUpdateStatus'])
    ->name('dashboard.bulk-status')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::delete('/dashboard/bulk-delete', [DashboardController::class, 'bulkDelete'])
    ->name('dashboard.bulk-delete')
    ->middleware(['auth', 'permission:pipeline.view', 'role:Senior Recruiter']);

Route::get('/dashboard/jobs', [DashboardController::class, 'jobs'])
    ->name('dashboard.jobs')
    ->middleware(['auth', 'permission:pipeline.view']);
Route::get('/dashboard/jobs/datatable', [DashboardController::class, 'jobsDatatable'])
    ->name('dashboard.jobs.datatable')
    ->middleware(['auth', 'permission:pipeline.view']);
Route::delete('/dashboard/jobs/bulk-delete', [DashboardController::class, 'jobBulkDelete'])
    ->name('dashboard.jobs.bulk-delete')
    ->middleware(['auth', 'permission:pipeline.view', 'role:Senior Recruiter']);

Route::patch('/dashboard/jobs/{job}/visibility', [DashboardController::class, 'toggleJobVisibility'])
    ->name('dashboard.jobs.visibility')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::get('/dashboard/trash', [DashboardController::class, 'trash'])
    ->name('dashboard.trash')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::post('/applicants/{id}/restore', [ApplicantController::class, 'restore'])
    ->name('applicants.restore')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::delete('/applicants/{id}/force-delete', [ApplicantController::class, 'forceDelete'])
    ->name('applicants.force-delete')
    ->middleware(['auth', 'permission:pipeline.view', 'role:Senior Recruiter']);

Route::put('/dashboard', [ProfileController::class, 'update'])->name('profile.update')->middleware('auth');
Route::put('/dashboard/password', [ProfileController::class, 'changePassword'])->name('profile.password')->middleware('auth');

Route::middleware('auth')->group(function(){
        Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks');
        Route::post('/bookmarks/{job}', [BookmarkController::class, 'store'])->name('bookmarks.store');
        Route::delete('/bookmarks/{job}', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');
});

Route::post('/jobs/{job}/apply',[ApplicantController::class, 'store'])->name('applicant.store')->middleware('auth');

Route::get('/my-applications', [ApplicantController::class, 'myApplications'])
    ->name('applicants.my-applications')
    ->middleware(['auth', 'permission:applications.view']);

Route::patch('/my-applications/{applicant}/hide', [ApplicantController::class, 'hide'])
    ->name('applicants.hide')
    ->middleware(['auth', 'permission:applications.view']);

Route::patch('/my-applications/{applicant}/unhide', [ApplicantController::class, 'unhide'])
    ->name('applicants.unhide')
    ->middleware(['auth', 'permission:applications.view']);

Route::patch('/my-applications/{applicant}/withdraw', [ApplicantController::class, 'withdraw'])
    ->name('applicants.withdraw')
    ->middleware(['auth', 'permission:applications.view']);

Route::patch('/my-applications/{applicant}/cancel-withdrawal', [ApplicantController::class, 'cancelWithdrawal'])
    ->name('applicants.cancel-withdrawal')
    ->middleware(['auth', 'permission:applications.view']);

Route::get('/applicants/{applicant}/detail', [ApplicantController::class, 'show'])
    ->name('applicants.show')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::get('/applicants/{applicant}/resume', [ApplicantController::class, 'resume'])
    ->name('applicants.resume')
    ->middleware('auth');

Route::delete('/applicants/{applicant}',[ApplicantController::class, 'destroy'])->name('applicant.destroy')->middleware('auth');

Route::get('/applicants/pipeline', [ApplicantController::class, 'pipeline'])
    ->name('applicants.pipeline')
    ->middleware('auth');

Route::get('/applicants/activity', [ApplicantController::class, 'activity'])
    ->name('applicants.activity')
    ->middleware('auth');

Route::get('/applicants/scheduled-interviews', [ApplicantController::class, 'scheduledInterviews'])
    ->name('applicants.scheduled-interviews')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::post('/applicants/{applicant}/interview-feedback', [ApplicantController::class, 'saveInterviewFeedback'])
    ->name('applicants.interview-feedback')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::view('/applicants/activity-livewire', 'applicants.activity-livewire')
    ->name('applicants.activity.livewire')
    ->middleware(['auth', 'permission:pipeline.view']);

Route::view('/applicants/pipeline-livewire', 'applicants.pipeline-livewire')
    ->name('applicants.pipeline.livewire')
    ->middleware(['auth', 'permission:pipeline.view']);


Route::post('/applicants/{applicant}/activity/store', [ApplicantController::class, 'storeActivity'])
    ->name('applicants.activity.store')
    ->middleware('auth');

Route::post('/applicants/{applicant}/activity/{activity}/update', [ApplicantController::class, 'updateActivity'])
    ->name('applicants.activity.update')
    ->middleware('auth');

Route::delete('/applicants/{applicant}/activity/{activity}', [ApplicantController::class, 'deleteActivity'])
    ->name('applicants.activity.delete')
    ->middleware('auth');

Route::post('/applicants/update-status', [ApplicantController::class, 'updateStatus'])
    ->name('candidate.update.status')
    ->middleware('auth');

Route::middleware(['auth', 'role:Senior Recruiter'])->group(function () {
    Route::get('/roles/manage', [RoleController::class, 'index'])
        ->name('roles.index');

    Route::put('/roles/{user}', [RoleController::class, 'update'])
        ->name('roles.update');

    Route::get('/recruiter/access', [RecruiterDelegateController::class, 'index'])
        ->name('recruiter.access.index');
    Route::post('/recruiter/access', [RecruiterDelegateController::class, 'store'])
        ->name('recruiter.access.store');
    Route::delete('/recruiter/access/{delegate}', [RecruiterDelegateController::class, 'destroy'])
        ->name('recruiter.access.destroy');
});
