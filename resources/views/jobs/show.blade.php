<x-layout>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <!-- Job Details Column -->
                <section class="md:col-span-3">
                    <div class="rounded-lg shadow-md bg-white p-3">
                        <div class="flex justify-between items-center">
                            <a class="block p-4 text-blue-700" href="{{ route('jobs.index') }}">
                                <i class="fa fa-arrow-alt-circle-left"></i>
                                Back To Listings
                            </a>

                            @can('update', $job)   
                            <div class="flex space-x-3 ml-4">
                                <a href="{{ route('jobs.edit', $job) }}" class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded">Edit</a>
                                <!-- Delete Form -->
                                <form method="POST" action="{{ route('jobs.destroy', $job) }}" onsubmit="return confirm('Are you sure you want to delete?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded">
                                        Delete
                                    </button>
                                </form>
                                <!-- End Delete Form -->
                            </div>
                            @endcan
                         

                        </div>
                        <div class="p-4">
                            <h2 class="text-xl font-semibold">
                                {{ $job->title }}
                            </h2>
                            <p class="text-gray-700 text-lg mt-2">
                               {{ $job->description }}
                            </p>
                            <ul class="my-4 bg-gray-100 p-4">
                                <li class="mb-2">
                                    <strong>Job Type:</strong> {{ $job->job_type }}
                                </li>
                                <li class="mb-2">
                                    <strong>Remote:</strong> {{ $job->remote ? 'Yes' : 'No' }}
                                </li>
                                <li class="mb-2">
                                    <strong>Salary:</strong> {{ is_null($job->salary) ? 'N/A' : '$' . number_format((float) $job->salary) }}
                                </li>
                                <li class="mb-2">
                                    <strong>CTC:</strong> {{ is_null($job->ctc_lpa) ? 'N/A' : number_format((float) $job->ctc_lpa, 1) . ' LPA' }}
                                </li>
                                <li class="mb-2">
                                    <strong>Site Location:</strong> {{ $job->city }}, {{ $job->state }}
                                </li>
                                  
                                 @if($job->tags)
                                <li class="mb-2">
                                    <strong>Tags:</strong>
                                    {{ ucwords(str_replace(',', ', ', $job->tags)) }}
                                </li>
                                @endif
                                @if($job->expires_at)
                                <li class="mb-2">
                                    <strong>Deadline:</strong>
                                    @if($job->isExpired())
                                        <span class="inline-flex items-center gap-1 ml-1 text-xs font-semibold bg-red-100 text-red-700 border border-red-200 px-2 py-0.5 rounded-full">
                                            <i class="fa fa-circle-xmark"></i> Closed · {{ $job->expires_at->format('d M Y') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 ml-1 text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-full">
                                            <i class="fa fa-clock"></i> {{ $job->expires_at->format('d M Y') }}
                                        </span>
                                    @endif
                                </li>
                                @endif
                            </ul>
                        </div>
                    </div>

                    <div class="container mx-auto p-4">

                        @if($job->requirements || $job->benefits)
                        <h2 class="text-xl font-semibold mb-4">Job Details</h2>
                        <div class="rounded-lg shadow-md bg-white p-4">
                            <h3 class="text-lg font-semibold mb-2 text-blue-500">
                                Job Requirements
                            </h3>
                            <p>
                                {{ $job->requirements }}
                            </p>
                            <h3 class="text-lg font-semibold mt-4 mb-2 text-blue-500">
                                Benefits
                            </h3>
                            <p>
                                 {{ $job->benefits }}
                            </p>
                        </div>
                        @endif



                    
            @if(auth()->check() && auth()->user()->hasRole('Applicant'))
            @if($job->isExpired())
                <div class="my-5 flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-4">
                    <i class="fa fa-ban text-red-500 text-xl"></i>
                    <div>
                        <p class="font-semibold text-red-700">Applications Closed</p>
                        <p class="text-sm text-red-500">The deadline for this position was {{ $job->expires_at->format('d M Y') }}.</p>
                    </div>
                </div>
            @else

            @if($job->tags && !empty($latestApplication?->skills))
            @php
                $requiredSkills  = collect(explode(',', $job->tags))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                $applicantSkills = collect(explode(',', $latestApplication->skills))->map(fn($s) => strtolower(trim($s)))->filter()->unique();
                $matched  = $requiredSkills->filter(fn($s) => $applicantSkills->contains(fn($a) => str_contains($a, $s) || str_contains($s, $a)));
                $missing  = $requiredSkills->diff($matched);
                $matchPct = $requiredSkills->count() > 0 ? round(($matched->count() / $requiredSkills->count()) * 100) : 0;
            @endphp
            <div class="my-4 rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-semibold text-gray-700">Skills Match</h4>
                    <span class="text-xs font-bold px-2 py-1 rounded-full
                        {{ $matchPct === 100 ? 'bg-green-100 text-green-700' : ($matchPct >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                        {{ $matchPct }}% match
                    </span>
                </div>

                <div class="w-full bg-gray-200 rounded-full h-2 mb-3">
                    <div class="h-2 rounded-full transition-all
                        {{ $matchPct === 100 ? 'bg-green-500' : ($matchPct >= 50 ? 'bg-amber-400' : 'bg-red-400') }}"
                        style="width: {{ $matchPct }}%"></div>
                </div>

                @if($matched->isNotEmpty())
                <div class="mb-2">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">You have</p>
                    <div class="flex flex-wrap gap-1">
                        @foreach($matched as $skill)
                            <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 text-xs font-medium px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                {{ ucfirst($skill) }}
                            </span>
                        @endforeach
                    </div>
                </div>
                @endif

                @if($missing->isNotEmpty())
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Missing from your profile</p>
                    <div class="flex flex-wrap gap-1">
                        @foreach($missing as $skill)
                            <span class="inline-flex items-center gap-1 bg-orange-100 text-orange-700 text-xs font-medium px-2 py-1 rounded-full">
                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                                {{ ucfirst($skill) }}
                            </span>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-orange-600">Add these skills to your application or make sure your resume reflects them.</p>
                </div>
                @endif
            </div>
            @elseif($job->tags && empty($latestApplication?->skills))
            <div class="my-4 rounded-lg border border-blue-100 bg-blue-50 p-3 text-sm text-blue-700">
                <i class="fa fa-circle-info mr-1"></i>
                This job requires: <strong>{{ ucwords(str_replace(',', ', ', $job->tags)) }}</strong>.
                Add your skills when applying so we can show your match score.
            </div>
            @endif

            <p class="my-5">
                Put "Job Application" as the subject of your email
                and attach your resume.
            </p>


    @php
        $applicationFields = ['full_name', 'contact_phone', 'contact_email', 'message', 'location', 'resume', 'ctc_lpa', 'expected_salary_lpa', 'relevant_experience', 'skills', 'notice_period', 'data_retention_consent'];
        $hasApplicationErrors = $errors->hasAny($applicationFields);
        $accountName = auth()->user()?->name ?? '';
        $accountEmail = auth()->user()?->email ?? '';
        $accountPhone = auth()->user()?->phone ?: ($latestApplication->contact_phone ?? '');
        $existingResumeUrl = !empty($latestApplication?->resume_path) ? route('applicants.resume', $latestApplication) : null;
    @endphp
    <div x-data="{open: @js($hasApplicationErrors)}">
                @if($alreadyApplied)
                    <div class="block w-full text-center px-5 py-2.5 shadow-sm rounded border text-base font-medium text-green-700 bg-green-100 cursor-default">
                        <i class="fa fa-check-circle mr-1"></i> Already Applied
                    </div>
                @else
                <button @click="open=true" class="block w-full text-center px-5 py-2.5 shadow-sm rounded border text-base font-medium cursor-pointer text-indigo-700 bg-indigo-100 hover:bg-indigo-200">
                    Apply Now
                </button>
                @endif

        <div x-cloak x-show="open" class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/50">
            <div class="min-h-full flex items-start sm:items-center justify-center p-4">
            <div @click.away="open=false" class="blue-scrollbar bg-white p-6 rounded-lg shadow-md w-full max-w-xl md:max-w-2xl max-h-[90vh] overflow-y-auto">
                <h3 class="text-lg font-semibold mb-4">
                    Apply for {{ $job->title }}
                </h3>
                <form
                    method="POST"
                    enctype="multipart/form-data"
                    action="{{route('applicant.store', $job)}}"
                    x-data="{ consent: @js((bool) old('data_retention_consent')), submitting: false }"
                    @submit="submitting = true"
                >
                     @csrf
                     @if ($hasApplicationErrors)
                         <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                             Please fix the highlighted fields and try again.
                         </div>
                    @endif
                    <div class="mb-4">
                        <label class="block text-gray-700" for="full_name_display">Full Name</label>
                        <input
                            id="full_name_display"
                            type="text"
                            value="{{ $accountName }}"
                            class="w-full cursor-not-allowed rounded border bg-gray-100 px-4 py-2 text-gray-600"
                            readonly
                        >
                        <p class="mt-2 text-xs text-gray-500">Your registered account name will be used for this application.</p>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700" for="contact_phone_display">Contact Phone</label>
                        <input
                            id="contact_phone_display"
                            type="text"
                            value="{{ $accountPhone }}"
                            class="w-full cursor-not-allowed rounded border bg-gray-100 px-4 py-2 text-gray-600"
                            readonly
                        >
                        <p class="mt-2 text-xs text-gray-500">Your registered phone number will be used. If it is empty, your latest application phone is shown.</p>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700" for="contact_email_display">Contact Email</label>
                        <input
                            id="contact_email_display"
                            type="email"
                            value="{{ $accountEmail }}"
                            class="w-full cursor-not-allowed rounded border bg-gray-100 px-4 py-2 text-gray-600"
                            readonly
                        >
                        <p class="mt-2 text-xs text-gray-500">Your registered account email will be used for this application.</p>
                    </div>


                    <x-inputs.text-area id="message" name="message" label="Cover Letter" value="{{ $latestApplication->message ?? '' }}" />


                    <x-inputs.text id="location" name="location" label="Your Current City" value="{{ $latestApplication->location ?? '' }}" />
                        
                    <x-inputs.text id="ctc_lpa" name="ctc_lpa" label="Your CTC (LPA)" type="number" min="1" max="50" step="0.1" value="{{ $latestApplication->ctc_lpa ?? '' }}" />

                    <x-inputs.text id="expected_salary_lpa" name="expected_salary_lpa" label="Expected Salary (LPA)" type="number" min="1" max="50" step="0.1" value="{{ $latestApplication->expected_salary_lpa ?? '' }}" />

                    <x-inputs.text id="relevant_experience" name="relevant_experience" label="Relevant Experience (Years)" type="number" min="0" max="50" step="0.1" value="{{ $latestApplication->relevant_experience ?? '' }}" />

                    @if($job->tags)
                        <div class="mb-2 rounded border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-600">
                            <span class="font-semibold">Skills required for this job:</span>
                            {{ ucwords(str_replace(',', ', ', $job->tags)) }}
                        </div>
                    @endif

                    <x-inputs.tags id="skills" name="skills" label="Your Skills" placeholder="e.g. DHCP Server, Intune, IP Config, JavaScript, Python" value="{{ $latestApplication->skills ?? '' }}" required />

                    <p class="-mt-2 mb-4 text-xs text-red-600">
                        Please specify your skills correctly and match the skills required for this job. If your resume does not reflect these skills, your application will not be selected.
                    </p>

                     <x-inputs.select id="notice_period" name="notice_period" label="Notice Period" :options="[ 'Immediate'=>'Immediate', '15 Days'=>'15 Days', '30 Days'=>'30 Days', '60 Days'=>'60 Days', '90 Days'=>'90 Days' ]" value="{{ $latestApplication->notice_period ?? old('notice_period') }}" />
 
                     @if ($existingResumeUrl)
                         <div class="mb-3 rounded border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                             <a href="{{ $existingResumeUrl }}" target="_blank" class="font-semibold underline">View Current Resume</a>
                             <p class="mt-1 text-xs text-blue-700">Upload a new PDF below only if you want to replace it for this application.</p>
                         </div>
                     @endif
                     <x-inputs.file id="resume" name="resume" label="{{ $existingResumeUrl ? 'Upload updated resume | PDF' : 'Upload your resume | PDF' }}" :required="! $existingResumeUrl" />

                     <div class="mb-4">
                         <label class="flex items-start gap-2 text-sm text-gray-700">
                             <input
                                 id="data_retention_consent"
                                 name="data_retention_consent"
                                 type="checkbox"
                                 value="1"
                                 class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                 x-model="consent"
                                 @checked(old('data_retention_consent'))
                                 required
                             />
                             <span>
                                 I consent to Workopia storing and processing my application data for recruitment purposes, including future job opportunities.
                             </span>
                         </label>
                         @error('data_retention_consent')
                             <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                         @enderror
                     </div>
 
                    <button
                    type="submit"
                    :disabled="submitting || !consent"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-md text-white bg-blue-500 hover:bg-blue-600 cursor-pointer disabled:bg-gray-400 disabled:cursor-not-allowed disabled:opacity-70"
                    x-bind:style="!consent ? 'background-color: #9ca3af !important; cursor: not-allowed !important; opacity: 0.7;' : ''"
                >
                    <svg x-show="submitting" class="animate-spin h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                    <span x-text="submitting ? 'Submitting...' : 'Submit Application'"></span>
                </button>


  
                     <button type="button" @click="open=false" style="margin-left:10px" class="bg-gray-300 hover:bg-gray-400 text-black px-4 py-2 rounded-md">Cancel</button>
 
                 </form>
            </div>
            </div>
        </div>
        
    </div>
            @endif {{-- isExpired --}}

    @elseif(auth()->check())
            <p class="my-5 bg-yellow-100 rounded-xl p-6 text-yellow-800">
                <i class="fas fa-info-circle"></i>
                Recruiters cannot apply for jobs.
            </p>
    @else
            <p class="my-5 bg-gray-200 rounded-xl p-6">
                <i class="fas fa-info-circle"></i>
                You must be logged in to apply for the job.
            </p>
    @endif

             




                        {{-- <a href="mailto:{{ $job->contact_email }}" class="block w-full text-center px-5 py-2.5 shadow-sm rounded border text-base font-medium cursor-pointer text-indigo-700 bg-indigo-100 hover:bg-indigo-200">
                            Apply Now
                        </a> --}}
                    </div>

                    
                </section>

                <!-- Sidebar -->
                <aside class="bg-white rounded-lg shadow-md p-5">
                    <h3 class="text-xl text-center mb-4 font-bold">
                        Company Info
                    </h3>
                    @if($job->company_logo_url)
                    <img src="{{ $job->company_logo_url }}" alt="Ad" class="w-full rounded-lg mb-4 m-auto">
                    @endif
                    <h4 class="text-lg font-bold">{{ $job->title }}</h4>

                    @if($job->description)
                    <p class="text-gray-700 text-lg my-3">
                       {{ $job->description }}
                    </p>
                    @endif

                    @if($job->website)
                    <a href="{{ $job->website }}" target="_blank" class="text-blue-500">Visit Website</a>
                    @endif

                    @guest
                    <p class="mt-10 bg-gray-200 text-gray-700 font-bold w-full px-2 py-4 rounded-full text-center">
                        <i class="fas fa-info-circle"></i> You must be logged in</br>
                        to Bookmark a job
                    </p>
                    @elseif(auth()->user()->hasRole('Applicant'))
                    <form method="POST" action="{{ auth()->user()->bookmarkedJobs()->where('job_id' , $job->id)->exists() ? route('bookmarks.destroy', $job->id) : route('bookmarks.store', $job->id) }}" class="mt-10">
                        @csrf
                        @if(auth()->user()->bookmarkedJobs()->where('job_id' , $job->id)->exists())
                        @method('DELETE')
                         <button type="submit" class="mt-10 bg-red-500 hover:bg-red-600 text-white font-bold w-full py-2 px-4 rounded-full flex items-center justify-center hover:bg-red-600"><i class="fas fa-bookmark mr-3"></i>Remove Bookmark
                        </button>
                        @else
                        <button type="submit" class="mt-10 bg-blue-500 hover:bg-blue-600 text-white font-bold w-full py-2 px-4 rounded-full flex items-center justify-center hover:bg-blue-600"><i class="fas fa-bookmark mr-3"></i> Bookmark
                        Listing</button>
                        @endif
                    </form>
                    @endguest


                </aside>
            </div>

              
</x-layout>
