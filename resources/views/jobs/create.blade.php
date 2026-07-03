<x-layout>
    
    <div class="bg-white mx-auto p-8 rounded-lg shadow-md w-full md:max-w-3xl">
                <h2 class="text-4xl text-center font-bold mb-4">
                    Create Job Listing
                </h2>
                <form method="POST" action="{{ route('jobs.store') }}" enctype="multipart/form-data"
                    x-data="{ submitting: false }" @submit="submitting = true">
                    @csrf
                    <h2 class="text-2xl font-bold mb-6 text-center text-gray-500">
                        Job Info
                    </h2>

            <x-inputs.text id="title" name="title" label="Job Title" placeholder="Software Engineer" value="{{ old('title') }}" />

            <x-inputs.text-area id="description" name="description" label="Job Description" placeholder="Job description..." value="{{ old('description') }}" />

            <x-inputs.text id="salary" name="salary" label="Annual Salary" type="number" placeholder="90000" min="0" max="2147483647" step="1" value="{{ old('salary') }}" />
         <x-inputs.text-area id="requirements" name="requirements" label="Requirements" placeholder="Bachelor's degree in Computer Science" rows=2 value="{{ old('requirements') }}" />

            <x-inputs.text-area id="benefits" name="benefits" label="Benefits" placeholder="Health insurance, 401k, paid time off" rows=2 value="{{ old('benefits') }}" />


        <x-inputs.text id="tags" name="tags" label="Tags" placeholder="development,coding, java, python" value="{{ old('tags') }}" />

        <x-inputs.text id="expires_at" name="expires_at" label="Application Deadline (optional)" type="date" value="{{ old('expires_at') }}" />

        <x-inputs.select id="job_type" name="job_type" label="Job Type" :options="[ 'Full-Time'=>'Full-Time', 'Part-Time'=>'Part-Time', 'Contract'=>'Contract', 'Temporary'=>'Temporary', 'Internship'=>'Internship', 'Volunteer'=>'Volunteer', 'On-Call'=>'On-Call' ]" value="{{ old('job_type') }}" />

        <x-inputs.select id="remote" name="remote" label="Remote" :options="[ '0'=>'No', '1'=>'Yes' ]" value="{{ old('remote') }}" />


    <x-inputs.text id="address" name="address" label="Address" placeholder="123 Main St" value="{{ old('address') }}" />

    <x-inputs.text id="city" name="city" label="City" placeholder="Albany" value="{{ old('city') }}" />

    <x-inputs.text id="state" name="state" label="State" placeholder="NY" value="{{ old('state') }}" />

    <x-inputs.text id="zipcode" name="zipcode" label="ZIP Code" placeholder="12201" value="{{ old('zipcode') }}" />


                    <h2 class="text-2xl font-bold mb-6 text-center text-gray-500">
                        Company Info
                    </h2>

                     <x-inputs.text id="company_name" name="company_name" label="Company Name" placeholder="Company name" value="{{ old('company_name') }}" />


                <x-inputs.text-area id="company_description" name="company_description" label="Company Description" placeholder="Enter company description" rows=2 value="{{ old('company_description') }}" />


                    <x-inputs.text id="company_website" name="company_website" label="Company Website" placeholder="Enter website" type="url" value="{{ old('company_website') }}" />


                    <x-inputs.text id="contact_phone" name="contact_phone" label="Contact Phone" placeholder="Enter phone" value="{{ old('contact_phone') }}" />

                      <x-inputs.text id="contact_email" name="contact_email" label="Contact Email" placeholder="Enter email" value="{{ old('contact_email') }}" />
                        
                <x-inputs.file id="company_logo" name="company_logo" label="Company Logo" />

               
                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        <button type="submit" :disabled="submitting"
                            class="w-full inline-flex items-center justify-center gap-2 bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="submitting" class="animate-spin h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                            <span x-text="submitting ? 'Saving...' : 'Save'"></span>
                        </button>

                        <button type="submit" name="publish_to_linkedin" value="1" :disabled="submitting"
                            class="w-full inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed">
                            <svg x-show="submitting" class="animate-spin h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                            <span x-text="submitting ? 'Saving...' : 'Save & Post to LinkedIn'"></span>
                        </button>
                    </div>
                </form>
            </div>
</x-layout> 
