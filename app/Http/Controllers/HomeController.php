<?php

namespace App\Http\Controllers;

use App\Models\Job;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    //
    public function index(){

        // session()->put('test', '123');
        // session()->forget('test');

        $jobs = Job::publiclyVisible()->latest()->limit(6)->get();
        return view('pages.index', compact('jobs'));
    }





}
