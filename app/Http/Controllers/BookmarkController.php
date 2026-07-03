<?php

namespace App\Http\Controllers;

use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\RedirectResponse;

class BookmarkController extends Controller
{
    //@desc get all users bookmark
    //@route::get /bookmarks
    public function index():View{
       $user = Auth::user();
       $bookmarks = $user->bookmarkedJobs()->orderBy('job_user_bookmark.created_at', 'desc')->paginate(9);
       return View('jobs.bookmarked')->with('bookmarks', $bookmarks);
    }

    // @desc create new bookmark jobs
    // @route::post /bookmarks
    public function store(Job $job): RedirectResponse{
         $user = Auth::user();

        //  Check if the job is already bookmarked
        if($user->bookmarkedJobs()->where('job_id', $job->id )->exists()){
            return back()->with('error','Job is already bookmarked');
        }

        //create a new bookmark
        $user->bookmarkedJobs()->attach($job->id);
        return back()->with('success', 'Job bookmarked successfully');
    }


    // @desc remove new bookmark jobs
    // @route::delete /bookmarks/{job}
    public function destroy(Job $job): RedirectResponse{
         $user = Auth::user();

        //  Check if the job is not already bookmarked
        if(!$user->bookmarkedJobs()->where('job_id', $job->id )->exists()){
            return back()->with('error','Job is not bookmarked');
        }

        //create a new bookmark
        $user->bookmarkedJobs()->detach($job->id);
        return back()->with('success', 'bookmarked successfully removed');
    }
}
