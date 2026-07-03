<x-layout>
    
    <div class="bg-white mx-auto p-8 rounded-lg shadow-md w-full md:max-w-3xl">
            <h2 class="text-4xl text-center font-bold mb-4">
                Update Job Listing  
            </h2>
            <form method="POST" action="{{ route('jobs.update', $job) }}" enctype="multipart/form-data"
                x-data="{ submitting: false }" @submit="submitting = true">
                @csrf
                @method('PUT')
                <h2 class="text-2xl font-bold mb-6 text-center text-gray-500">
                    Job Info
                </h2>
                    
<x-inputs.text id="title" name="title" label="Job Title" placeholder="Software Engineer" value="{{ old('title', $job->title) }}" />

<x-inputs.text-area id="description" name="description" label="Job Description" placeholder="Job description..." value="{{ old('description', $job->description) }}" />

<x-inputs.text id="salary" name="salary" label="Annual Salary" type="number" placeholder="90000" value="{{ old('salary', $job->salary) }}" min="0" max="2147483647" step="1" />   

<x-inputs.text-area id="requirements" name="requirements" label="Requirements" placeholder="Bachelor's degree in Computer Science" rows=2 value="{{ old('requirements', $job->requirements) }}" />

<x-inputs.text-area id="benefits" name="benefits" label="Benefits" placeholder="Health insurance, 401k, paid time off" rows=2 value="{{ old('benefits', $job->benefits) }}" />

<x-inputs.text id="tags" name="tags" label="Tags" placeholder="development,coding, java, python" value="{{ old('tags', $job->tags) }}" />

<x-inputs.text id="expires_at" name="expires_at" label="Application Deadline (optional)" type="date" value="{{ old('expires_at', $job->expires_at?->format('Y-m-d')) }}" />

<x-inputs.select id="job_type" name="job_type" label="Job Type" :options="[ 'Full-Time'=>'Full-Time', 'Part-Time'=>'Part-Time', 'Contract'=>'Contract', 'Temporary'=>'Temporary', 'Internship'=>'Internship', 'Volunteer'=>'Volunteer', 'On-Call'=>'On-Call' ]" :value="old('job_type', $job->job_type)" />

<x-inputs.select id="remote" name="remote" label="Remote" :options="[ '0'=>'No', '1'=>'Yes' ]" :value="old('remote', $job->remote)" />

<x-inputs.text id="address" name="address" label="Address" placeholder="123 Main St" value="{{ old('address', $job->address) }}" />

    <x-inputs.text id="city" name="city" label="City" placeholder="Albany" value="{{ old('city', $job->city) }}" />

    <x-inputs.text id="state" name="state" label="State" placeholder="NY" value="{{ old('state', $job->state) }}" />
    <x-inputs.text id="zipcode" name="zipcode" label="ZIP Code" placeholder="12201" value="{{ old('zipcode', $job->zipcode) }}" />

                  
                    <h2 class="text-2xl font-bold mb-6 text-center text-gray-500">
                        Company Info
                    </h2>

                     <x-inputs.text id="company_name" name="company_name" label="Company Name" placeholder="Company name" value="{{ old('company_name', $job->company_name) }}" />


                <x-inputs.text-area id="company_description" name="company_description" label="Company Description" placeholder="Enter company description" rows=2 value="{{ old('company_description', $job->company_description) }}" />

                   
                    <x-inputs.text id="company_website" name="company_website" label="Company Website" placeholder="Enter website" type="url" value="{{ old('company_website', $job->company_website) }}" />


                    <x-inputs.text id="contact_phone" name="contact_phone" label="Contact Phone" placeholder="Enter phone" value="{{ old('contact_phone', $job->contact_phone) }}" />

                      <x-inputs.text id="contact_email" name="contact_email" label="Contact Email" placeholder="Enter email" value="{{ old('contact_email', $job->contact_email) }}" />
                        
                <x-inputs.file id="company_logo" name="company_logo" label="Company Logo" />

               
                    <button type="submit" :disabled="submitting"
                        class="w-full inline-flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white px-4 py-2 my-3 rounded focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed">
                        <svg x-show="submitting" class="animate-spin h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                        <span x-text="submitting ? 'Saving...' : 'Save'"></span>
                    </button>
                </form>
            </div>
</x-layout> 
