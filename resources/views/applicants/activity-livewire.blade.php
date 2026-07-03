<x-recruiter-layout>
    @push('styles')
        @livewireStyles
    @endpush

    <livewire:applicants.activity-board-livewire />

    @push('scripts')
        @livewireScripts
    @endpush
</x-recruiter-layout>
