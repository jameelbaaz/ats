<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\RecruiterDelegate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class RecruiterDelegateController extends Controller
{
    public function index()
    {
        $recruiters = User::role('Recruiter')->orderBy('name')->get();

        $delegates = RecruiterDelegate::with(['owner', 'delegate', 'grantedBy', 'job'])
            ->latest()
            ->get();

        $jobs = Job::whereIn('user_id', $recruiters->pluck('id'))
            ->orderBy('title')
            ->get(['id', 'title', 'user_id']);

        // For the User Roles tab
        $users = User::with('roles')->orderBy('name')->get();
        $roles = Role::orderBy('name')->pluck('name');

        return view('recruiter.manage-access', compact('recruiters', 'delegates', 'jobs', 'users', 'roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'owner_id'    => ['required', 'exists:users,id', 'different:delegate_id'],
            'delegate_id' => ['required', 'exists:users,id'],
            'job_id'      => ['nullable', 'exists:job_listings,id'],
        ]);

        $owner    = User::findOrFail($request->owner_id);
        $delegate = User::findOrFail($request->delegate_id);

        if (! $owner->hasRole('Recruiter') || ! $delegate->hasRole('Recruiter')) {
            return back()->with('error', 'Both users must be Recruiters.');
        }

        $jobId = $request->filled('job_id') ? (int) $request->job_id : null;

        $exists = RecruiterDelegate::where('owner_id', $request->owner_id)
            ->where('delegate_id', $request->delegate_id)
            ->where('job_id', $jobId)
            ->exists();

        if ($exists) {
            return back()->with('info', 'This access rule already exists.');
        }

        RecruiterDelegate::create([
            'owner_id'    => $request->owner_id,
            'delegate_id' => $request->delegate_id,
            'job_id'      => $jobId,
            'granted_by'  => Auth::id(),
        ]);

        $jobLabel = $jobId ? (Job::find($jobId)?->title ?? 'that job') : 'all jobs';

        return back()->with('success', "{$delegate->name} can now see {$owner->name}'s {$jobLabel}.");
    }

    public function destroy(RecruiterDelegate $delegate)
    {
        $delegate->load(['owner', 'delegate']);
        $name  = $delegate->delegate->name;
        $owner = $delegate->owner->name;
        $delegate->delete();

        return back()->with('success', "{$name} can no longer see {$owner}'s jobs.");
    }
}
