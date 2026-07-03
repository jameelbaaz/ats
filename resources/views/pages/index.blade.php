<x-layout>
    <x-slot name="title">
        Home | Workopia
    </x-slot>

    <h2 class="text-3xl text-center font-bold mb-4 border border-gray-300 p-5">Welcome to WorkForce</h2>

  

     <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
   
       @foreach ($jobs as $job)    
        <x-job-card :job="$job" />
        @endforeach
     </div>

     <a href="{{ route('jobs.index') }}" class="block text-center text-xl ">
        <i class="fa fa-arrow-alt-circle-right"></i>
        See All Jobs</a>
       
  

   <x-bottom-banner />
</x-layout>