<x-layout>

 <div class="bg-blue-900 p-4 mb-4 flex justify-center items-center-rounded">
   <x-search />
 </div>

 {{-- Back Button --}}
  @if (request()->has('keywords') || request()->has('location'))
    <a href="{{ route('jobs.index') }}" class="bg-gray-700 text-white px-4 py-2 rounded mb-4 inline-block hover:bg-gray-400">
      <i class="fas fa-arrow-left mr-1"></i>
      Back
    </a>
  @endif
 {{-- Back Button --}}

  @if($jobs->isNotEmpty())

     <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
   
       @foreach ($jobs as $job)    
        <x-job-card :job="$job" />
        @endforeach
</div>
       
      @else
    <p>No jobs available.</p>
  @endif

  {{-- Pagination Links --}}
  <div class="mt-4">
    {{ $jobs->links() }}
  </div>

</x-layout>