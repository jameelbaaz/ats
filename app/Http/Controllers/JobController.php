<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Services\LinkedInService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Job;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\RedirectResponse;

class JobController extends Controller
{

    use AuthorizesRequests;
    /**
     * Display a listing of the resource.
     */
    public function index():View
    {
        // $value = session()->get('test');
        // dd($value);
        $jobs = Job::publiclyVisible()->latest()->paginate(9);
        return view('jobs.index', compact('jobs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
        // if(!Auth::check()){
        //     return redirect()->route('login');
        // }
        return view('jobs.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd($request->file('company_logo'));

        $validatedData = $request->validate([
            'title'=>'required|string|max:255',
            'description'=> 'required|string',
            'salary'=> 'nullable|integer|min:0|max:2147483647',
            'ctc_lpa' => 'nullable|numeric|min:1|max:9999.9|decimal:0,1',
            'tags'=>'nullable|string',
            'expires_at' => 'nullable|date|after:today',
            'job_type'=> 'required|string',
            'remote'=>'required|boolean',
            'requirements'=> 'nullable|string',
            'benefits'=> 'nullable|string',
            'address'=> 'nullable|string',
            'city'=> 'required|string',
            'state'=> 'required|string',
            'zipcode'=> 'nullable|string',
            'contact_email'=> 'required|string',
            'contact_phone'=>'nullable|string',
            'company_name'=>'required|string',
            'company_description'=>'nullable|string',
            'company_logo'=>'nullable|image|mimes:jpeg,jpg,png|max:2048',
            'company_website'=>'nullable|url'
        ]);
        // Hard coede user_id
        $validatedData['user_id']=auth()->user()->id;

        if($request->hasFile('company_logo')){
            // Store the file and get the path
            $path = $request->file('company_logo')->store('logos', 'public');

            // add path to validatedData
            $validatedData['company_logo'] = $path;
        }


        // Submit to Database
        $job = Job::create($validatedData);

        if (! $request->boolean('publish_to_linkedin')) {
            return redirect()->route('jobs.index')->with('success', 'Job Listing Created Successfully');
        }

        /** @var \App\Models\User $user */
        $user = $request->user();
        $linkedIn = app(LinkedInService::class);

        if (! $linkedIn->isConfigured()) {
            return redirect()->route('jobs.show', $job)
                ->with('error', 'Job created, but LinkedIn is not configured. Add LINKEDIN_CLIENT_ID, LINKEDIN_CLIENT_SECRET and LINKEDIN_REDIRECT_URI.');
        }

        $tokenExpired = $user->linkedin_token_expires_at && now()->greaterThanOrEqualTo($user->linkedin_token_expires_at);
        $missingLinkedInAuth = blank($user->linkedin_access_token) || blank($user->linkedin_person_urn) || $tokenExpired;

        if ($missingLinkedInAuth) {
            return redirect()->route('linkedin.connect', ['job_id' => $job->id])
                ->with('success', 'Job created. Connect LinkedIn to publish it.');
        }

        try {
            $linkedIn->publishJob($job, $user->linkedin_access_token, $user->linkedin_person_urn);

            return redirect()->route('jobs.show', $job)
                ->with('success', 'Job Listing Created and posted to LinkedIn successfully.');
        } catch (\Throwable $e) {
            return redirect()->route('jobs.show', $job)
                ->with('error', 'Job created, but LinkedIn posting failed: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Job $job)
    {
        $latestApplication = null;
        $alreadyApplied = false;

        if (auth()->check()) {
            $latestApplication = Applicant::query()
                ->where('user_id', auth()->id())
                ->latest()
                ->first();

            $alreadyApplied = Applicant::where('job_id', $job->id)
                ->where('user_id', auth()->id())
                ->exists();
        }

        return view('jobs.show', compact('job', 'latestApplication', 'alreadyApplied'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Job $job) : View
    {
        // 

         // Check the user
        $this->authorize('update', $job);
        return view('jobs.edit', compact('job'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Job $job): RedirectResponse
    {

        // Check the user
        $this->authorize('update', $job);

        //
         $validatedData = $request->validate([
            'title'=>'required|string|max:255',
            'description'=> 'required|string',
            'salary'=> 'nullable|integer|min:0|max:2147483647',
            'ctc_lpa' => 'nullable|numeric|min:1|max:9999.9|decimal:0,1',
            'tags'=>'nullable|string',
            'expires_at' => 'nullable|date',
            'job_type'=> 'required|string',
            'remote'=>'required|boolean',
            'requirements'=> 'nullable|string',
            'benefits'=> 'nullable|string',
            'address'=> 'nullable|string',
            'city'=> 'required|string',
            'state'=> 'required|string',
            'zipcode'=> 'nullable|string',
            'contact_email'=> 'required|string',
            'contact_phone'=>'nullable|string',
            'company_name'=>'required|string',
            'company_description'=>'nullable|string',
            'company_logo'=>'nullable|image|mimes:jpeg,jpg,png|max:2048',
            'company_website'=>'nullable|url'
        ]);
        // Hard coede user_id 
        // $validatedData['user_id']=1;

        if($request->hasFile('company_logo')){
            // Delete the old logo
            // Storage::delete('public/logos/' .basename($job->company_logo));
             // Delete old logo
            if ($job->company_logo) {
                Storage::disk('public')->delete($job->company_logo);
            }

            // Store the file and get the path
            $path = $request->file('company_logo')->store('logos', 'public');

            // add path to validatedData
            $validatedData['company_logo'] = $path;
        }

        // Submit to Database
        $job->update($validatedData);

        return redirect()->route('jobs.index')->with('success', 'Job Listing Updated Successfully');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Job $job) : RedirectResponse
    {

      // Check the user
        $this->authorize('delete', $job);


        //Delete the logo if it exists
        if($job->company_logo){
            Storage::disk('public')->delete($job->company_logo);
        }

        $job->delete();

        // Check if request came from dashboard
        if(request()->query('from')==='dashboard'){
             return redirect()->route('dashboard')->with('success', 'Job Listing Deleted Successfully');

        }

            return redirect()->route('jobs.index')->with('success', 'Job Listing Deleted Successfully');

        
    }

    
    public function share(){
        return 'Share';
    }



    // @desc search for the jobs
    // @Route::get /jobs/search
    public function search(Request $request): View{

        $keywords= strtolower($request->input('keywords'));
        $location= strtolower($request->input('location'));

        $query = Job::publiclyVisible();

        if($keywords){
            $query->where(function ($q) use ($keywords){
                $q->whereRaw('LOWER(title) like ?', ['%' . $keywords . '%'])
                ->orwhereRaw('LOWER(tags) like ?',['%' . $keywords . '%']);
            });
        }
        if($location){
            $query->where(function ($q) use ($location){
                $q->whereRaw('LOWER(address) like ?', ['%' . $location . '%'])
                ->orwhereRaw('LOWER(city) like ?',['%' . $location . '%'])
                ->orwhereRaw('LOWER(state) like ?',['%' . $location . '%'])
                ->orwhereRaw('LOWER(zipcode) like ?',['%' . $location . '%']);
            });
        }

        $jobs = $query->paginate(12);

        return View('jobs.index')->with('jobs', $jobs);
    }

}
