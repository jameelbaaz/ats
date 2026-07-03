<x-layout>
    <h2 class="text-3xl text-center mb-4 font-bold border border-gray-300 p-3">
        Bookmarked Jobs
    </h2>
    <div class="grid grid-cols-1 gap-4 mb-4 md:grid-cols-3">
        @forelse($bookmarks as $job)
            <x-job-card :job="$job" />
        @empty
            <p class="text-center text-gray-500 col-span-full">You have no bookmarked jobs.</p>
        @endforelse
    </div>
</x-layout>